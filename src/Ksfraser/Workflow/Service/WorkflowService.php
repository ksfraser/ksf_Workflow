<?php

declare(strict_types=1);

namespace Ksfraser\Workflow\Service;

use Ksfraser\Workflow\Entity\WorkflowAction;
use Ksfraser\Workflow\Entity\WorkflowDefinition;
use Ksfraser\Workflow\Entity\WorkflowLeg;
use Ksfraser\Workflow\Entity\WorkflowLegAction;
use Ksfraser\Workflow\Entity\WorkflowTrigger;
use Ksfraser\Workflow\Events\WorkflowActionExecutedEvent;
use Ksfraser\Workflow\Events\WorkflowLegTransitionedEvent;
use Ksfraser\Workflow\Events\WorkflowModuleHookNames;
use Ksfraser\Workflow\Events\WorkflowTriggeredEvent;

/**
 * WorkflowService — evaluates triggers and state-machine legs, executes
 * ordered actions per leg, and dispatches module hooks.
 *
 * Two entry points:
 *   - evaluateTriggers()   — field-condition triggers (existing behavior)
 *   - evaluateLegs()       — state-transition legs (new: from → to + actions)
 *
 * Both dispatch via hook_invoke_all() so modules can react via
 * before_<entityType>_<action> / after_<entityType>_<action> hooks
 * without knowing about the workflow library.
 *
 * PHP 8.1 compatible.
 *
 * @package Ksfraser\Workflow\Service
 * @since   2.0.0
 */
class WorkflowService
{
    /** @var WorkflowTrigger[] */
    private array $triggers = [];
    /** @var WorkflowLeg[] */
    private array $legs = [];
    /** @var WorkflowLegAction[] */
    private array $legActions = [];
    private bool $dbAvailable = false;

    /** @var callable|null fn(string $hookName, array &$data): mixed|null */
    private mixed $hookDispatcher = null;

    public function __construct()
    {
        $this->dbAvailable = function_exists('db_query') && function_exists('db_escape');
    }

    /**
     * Inject a hook dispatcher. When set, the service calls
     * $dispatcher(string $hookName, array &$data) for module hooks.
     *
     * @param callable $dispatcher
     */
    public function setHookDispatcher(?callable $dispatcher): void
    {
        $this->hookDispatcher = $dispatcher;
    }

    /**
     * Dispatch a module hook if a dispatcher is registered.
     *
     * @param string $hookName
     * @param array $data
     * @return mixed|null
     */
    private function dispatchHook(string $hookName, array &$data): mixed
    {
        if ($this->hookDispatcher !== null) {
            return ($this->hookDispatcher)($hookName, $data);
        }
        return null;
    }

    /** @param WorkflowTrigger $trigger */
    public function addTrigger(WorkflowTrigger $trigger): void
    {
        $this->triggers[] = $trigger;
    }

    /** @param WorkflowLeg $leg */
    public function addLeg(WorkflowLeg $leg): void
    {
        $this->legs[] = $leg;
    }

    /** @param WorkflowLegAction $action */
    public function addLegAction(WorkflowLegAction $action): void
    {
        $this->legActions[] = $action;
    }

    /** @param WorkflowAction $action */
    public function addAction(WorkflowAction $action): void
    {
        $this->legActions[] = $action;
    }

    /**
     * Evaluate field-condition triggers (existing behavior).
     *
     * @param string $entityType
     * @param array $entity
     * @param array|null $oldEntity
     * @return WorkflowTrigger[]
     */
    public function evaluateTriggers(string $entityType, array $entity, ?array $oldEntity = null): array
    {
        $matchingTriggers = [];

        foreach ($this->triggers as $trigger) {
            if ($trigger->entityType !== $entityType) {
                continue;
            }

            if ($trigger->evaluate($entity, $oldEntity)) {
                $matchingTriggers[] = $trigger;
            }
        }

        usort($matchingTriggers, fn($a, $b) => ($b->priority ?? 0) <=> ($a->priority ?? 0));

        return $matchingTriggers;
    }

    /**
     * Execute all actions for a trigger (existing behavior).
     *
     * @param int $triggerId
     * @param array &$entity
     * @param array|null $context
     * @return bool
     */
    public function executeWorkflow(int $triggerId, array &$entity, ?array $context = null): bool
    {
        $actions = $this->getActionsForTrigger($triggerId);

        $success = true;

        foreach ($actions as $action) {
            if (!$action->execute($entity, $context)) {
                $success = false;
            }
        }

        return $success;
    }

    /**
     * Run trigger-based workflows (existing behavior).
     *
     * @return array
     */
    public function runWorkflows(string $entityType, array $entity, ?array $oldEntity = null, ?array $context = null): array
    {
        $results = [
            'triggers_fired' => [],
            'actions_executed' => 0,
            'errors' => [],
        ];

        $matchingTriggers = $this->evaluateTriggers($entityType, $entity, $oldEntity);

        foreach ($matchingTriggers as $trigger) {
            $results['triggers_fired'][] = $trigger->id;

            $payload = [
                'trigger_id' => $trigger->id,
                'entity_type' => $entityType,
                'entity_id' => $entity['id'] ?? 0,
            ];
            $this->dispatchHook('workflow.triggered', $payload);

            if ($this->executeWorkflow($trigger->id, $entity, $context)) {
                $results['actions_executed']++;
            } else {
                $results['errors'][] = "Trigger {$trigger->id} failed";
            }
        }

        return $results;
    }

    /**
     * Evaluate state-transition legs for a given from_state.
     *
     * Returns all active legs whose from_state matches and whose condition
     * evaluates to true against the entity/old_entity.
     *
     * Legs are sorted by id (insertion order); callers can re-sort if needed.
     *
     * @param WorkflowDefinition $definition
     * @param string $fromState
     * @param array $entity
     * @param array|null $oldEntity
     * @return WorkflowLeg[]
     */
    public function evaluateLegs(WorkflowDefinition $definition, string $fromState, array $entity, ?array $oldEntity = null): array
    {
        $matchingLegs = [];

        foreach ($this->legs as $leg) {
            if ($leg->definitionId !== $definition->id) {
                continue;
            }
            if ($leg->fromState !== $fromState) {
                continue;
            }
            if ($leg->toState === null) {
                continue;
            }
            if (!$leg->matches($entity, $oldEntity)) {
                continue;
            }

            $matchingLegs[] = $leg;
        }

        usort($matchingLegs, fn($a, $b) => ($a->id ?? 0) <=> ($b->id ?? 0));

        return $matchingLegs;
    }

    /**
     * Get all actions for a leg, sorted by sort_order.
     *
     * @param int $legId
     * @return WorkflowLegAction[]
     */
    public function getActionsForLeg(int $legId): array
    {
        $actions = array_filter($this->legActions, fn($a) => $a->legId === $legId && $a->isActive);
        usort($actions, fn($a, $b) => ($a->sortOrder ?? 0) <=> ($b->sortOrder ?? 0));
        return array_values($actions);
    }

    /**
     * Traverse a leg: execute all its actions in sort_order, then dispatch
     * the leg_transitioned event and module hooks.
     *
     * @param WorkflowLeg $leg
     * @param WorkflowDefinition $definition
     * @param string $fromState
     * @param string $toState
     * @param string $entityType
     * @param int $entityId
     * @param array $entity
     * @param array|null $oldEntity
     * @param array|null $context
     * @return array ['leg_id'=>int, 'from'=>string, 'to'=>string, 'actions_executed'=>int, 'errors'=>array]
     */
    public function traverseLeg(
        WorkflowLeg $leg,
        WorkflowDefinition $definition,
        string $fromState,
        string $toState,
        string $entityType,
        int $entityId,
        array $entity,
        ?array $oldEntity = null,
        ?array $context = null
    ): array {
        $result = [
            'leg_id' => $leg->id,
            'from' => $fromState,
            'to' => $toState,
            'actions_executed' => 0,
            'errors' => [],
        ];

        $actions = $this->getActionsForLeg($leg->id ?? 0);

        foreach ($actions as $action) {
            $actionName = $action->name ?? $action->actionType ?? 'unknown';

            // before_<entityType>_<action> module hook
            $beforeHook = WorkflowModuleHookNames::before($entityType, $actionName);
            $beforePayload = [
                'hook' => $beforeHook,
                'entity_type' => $entityType,
                'entity_id' => $entityId,
                'leg_id' => $leg->id,
                'action' => $actionName,
                'action_type' => $action->actionType,
                'action_config' => $action->actionConfig,
                'context' => $context ?? [],
            ];
            $this->dispatchHook($beforeHook, $beforePayload);

            // Execute the action
            $executed = false;
            try {
                if ($action instanceof WorkflowLegAction) {
                    $tmpAction = new WorkflowAction();
                    $tmpAction->id = $action->id;
                    $tmpAction->name = $action->name;
                    $tmpAction->actionType = $action->actionType;
                    $tmpAction->actionConfig = $action->actionConfig;
                    $tmpAction->order = $action->sortOrder;
                    $tmpAction->isActive = $action->isActive;
                    $executed = $tmpAction->execute($entity, $context ?? []);
                } elseif ($action instanceof WorkflowAction) {
                    $executed = $action->execute($entity, $context ?? []);
                }
            } catch (\Throwable $e) {
                $result['errors'][] = "Action {$actionName} ({$action->actionType}) threw: " . $e->getMessage();
                $executed = false;
            }

            $result['actions_executed'] += (int) $executed;

            // after_<entityType>_<action> module hook
            $afterHook = WorkflowModuleHookNames::after($entityType, $actionName);
            $afterPayload = [
                'hook' => $afterHook,
                'entity_type' => $entityType,
                'entity_id' => $entityId,
                'leg_id' => $leg->id,
                'action' => $actionName,
                'action_type' => $action->actionType,
                'action_config' => $action->actionConfig,
                'executed' => $executed,
                'context' => $context ?? [],
            ];
            $this->dispatchHook($afterHook, $afterPayload);

            $result['actionResults'][] = [
                'action_id' => $action->id,
                'action_name' => $actionName,
                'action_type' => $action->actionType,
                'executed' => $executed,
            ];
        }

        // Dispatch the leg_transitioned event
        $event = new WorkflowLegTransitionedEvent(
            $leg->id ?? 0,
            $definition->name ?? 'unknown',
            $fromState,
            $toState,
            $entityType,
            $entityId,
            $result['actionResults']
        );
        $eventPayload = [
            'event' => $event,
            'leg_id' => $event->getLegId(),
            'definition_name' => $event->getDefinitionName(),
            'from_state' => $event->getFromState(),
            'to_state' => $event->getToState(),
            'entity_type' => $event->getEntityType(),
            'entity_id' => $event->getEntityId(),
            'action_results' => $event->getActionResults(),
        ];
        $this->dispatchHook('workflow.leg_transitioned', $eventPayload);

        return $result;
    }

    /**
     * Get actions for a trigger (existing behavior).
     *
     * @param int $triggerId
     * @return WorkflowAction[]
     */
    private function getActionsForTrigger(int $triggerId): array
    {
        return array_values(array_filter($this->legActions, fn($a) => $a->legId === $triggerId && $a->isActive));
    }

    /**
     * Create a workflow from config (existing behavior).
     *
     * @param string $name
     * @param string $entityType
     * @param array $config
     * @return WorkflowDefinition
     */
    public function createWorkflowFromConfig(string $name, string $entityType, array $config): WorkflowDefinition
    {
        $workflow = new WorkflowDefinition();
        $workflow->name = $name;
        $workflow->entityType = $entityType;
        $workflow->states = $config['states'] ?? [];
        $workflow->initialState = $config['initial_state'] ?? $config['states'][0] ?? null;
        $workflow->isActive = true;

        foreach ($config['legs'] ?? [] as $legData) {
            $leg = new WorkflowLeg();
            $leg->definitionId = $workflow->id;
            $leg->fromState = $legData['from_state'] ?? '';
            $leg->toState = $legData['to_state'] ?? '';
            $leg->condition = $legData['condition'] ?? null;
            $leg->isActive = $legData['is_active'] ?? true;

            $workflow->legs[] = $leg;

            foreach ($legData['actions'] ?? [] as $actionData) {
                $action = new WorkflowLegAction();
                $action->legId = $leg->id;
                $action->name = $actionData['name'] ?? '';
                $action->actionType = $actionData['type'] ?? 'update_field';
                $action->actionConfig = $actionData['config'] ?? [];
                $action->sortOrder = $actionData['sort_order'] ?? 0;
                $action->isActive = true;

                $workflow->actions[] = $action;
            }
        }

        return $workflow;
    }
}
