<?php

declare(strict_types=1);

namespace Ksfraser\Workflow\Service;

use Ksfraser\Workflow\Entity\WorkflowAction;
use Ksfraser\Workflow\Entity\WorkflowDefinition;
use Ksfraser\Workflow\Entity\WorkflowLeg;
use Ksfraser\Workflow\Entity\WorkflowLegAction;
use Ksfraser\Workflow\Entity\WorkflowTrigger;

/**
 * WorkflowService — evaluates triggers and state-machine legs, executes
 * ordered actions per leg, and returns results.
 *
 * This package is framework-agnostic. It does not call FA's hook_invoke_all()
 * or any framework-specific dispatcher. Consuming frameworks (e.g.
 * ksf_FA_Workflow) wrap this service and dispatch module hooks such as
 * before_<entityType>_<action> / after_<entityType>_<action> from the
 * returned action results.
 *
 * PHP 7.3 compatible.
 *
 * @package Ksfraser\Workflow\Service
 * @since   2.0.0
 */
class WorkflowService
{
    /** @var WorkflowTrigger[] */
    private $triggers = array();

    /** @var WorkflowLeg[] */
    private $legs = array();

    /** @var WorkflowLegAction[] */
    private $legActions = array();

    /** @var bool */
    private $dbAvailable = false;

    public function __construct()
    {
        $this->dbAvailable = function_exists('db_query') && function_exists('db_escape');
    }

    /** @param WorkflowTrigger $trigger */
    public function addTrigger(WorkflowTrigger $trigger)
    {
        $this->triggers[] = $trigger;
    }

    /** @param WorkflowLeg $leg */
    public function addLeg(WorkflowLeg $leg)
    {
        $this->legs[] = $leg;
    }

    /** @param WorkflowLegAction $action */
    public function addLegAction(WorkflowLegAction $action)
    {
        $this->legActions[] = $action;
    }

    /** @param WorkflowAction $action */
    public function addAction(WorkflowAction $action)
    {
        $this->legActions[] = $action;
    }

    /**
     * Evaluate field-condition triggers.
     *
     * @param string $entityType
     * @param array $entity
     * @param array|null $oldEntity
     * @return WorkflowTrigger[]
     */
    public function evaluateTriggers($entityType, array $entity, array $oldEntity = null)
    {
        $matchingTriggers = array();

        foreach ($this->triggers as $trigger) {
            if ($trigger->entityType !== $entityType) {
                continue;
            }

            if ($trigger->evaluate($entity, $oldEntity)) {
                $matchingTriggers[] = $trigger;
            }
        }

        usort($matchingTriggers, function ($a, $b) {
            $pa = isset($a->priority) ? (int) $a->priority : 0;
            $pb = isset($b->priority) ? (int) $b->priority : 0;
            if ($pa === $pb) {
                return 0;
            }
            return $pa < $pb ? 1 : -1;
        });

        return $matchingTriggers;
    }

    /**
     * Execute all actions for a trigger.
     *
     * @param int $triggerId
     * @param array &$entity
     * @param array|null $context
     * @return bool
     */
    public function executeWorkflow($triggerId, array &$entity, array $context = null)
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
     * Run trigger-based workflows and return a result summary.
     *
     * @return array ['triggers_fired'=>int[], 'actions_executed'=>int, 'errors'=>string[]]
     */
    public function runWorkflows($entityType, array $entity, array $oldEntity = null, array $context = null)
    {
        $results = array(
            'triggers_fired'   => array(),
            'actions_executed' => 0,
            'errors'           => array(),
        );

        $matchingTriggers = $this->evaluateTriggers($entityType, $entity, $oldEntity);

        foreach ($matchingTriggers as $trigger) {
            $results['triggers_fired'][] = $trigger->id;

            if ($this->executeWorkflow($trigger->id, $entity, $context)) {
                $results['actions_executed']++;
            } else {
                $results['errors'][] = 'Trigger ' . $trigger->id . ' failed';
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
     * @param WorkflowDefinition $definition
     * @param string $fromState
     * @param array $entity
     * @param array|null $oldEntity
     * @return WorkflowLeg[]
     */
    public function evaluateLegs(WorkflowDefinition $definition, $fromState, array $entity, array $oldEntity = null)
    {
        $matchingLegs = array();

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

        usort($matchingLegs, function ($a, $b) {
            $pa = isset($a->id) ? (int) $a->id : 0;
            $pb = isset($b->id) ? (int) $b->id : 0;
            if ($pa === $pb) {
                return 0;
            }
            return $pa < $pb ? -1 : 1;
        });

        return $matchingLegs;
    }

    /**
     * Get all actions for a leg, sorted by sort_order.
     *
     * @param int $legId
     * @return WorkflowLegAction[]
     */
    public function getActionsForLeg($legId)
    {
        $actions = array_filter($this->legActions, function ($a) use ($legId) {
            return $a->legId === $legId && $a->isActive;
        });
        usort($actions, function ($a, $b) {
            $sa = isset($a->sortOrder) ? (int) $a->sortOrder : 0;
            $sb = isset($b->sortOrder) ? (int) $b->sortOrder : 0;
            if ($sa === $sb) {
                return 0;
            }
            return $sa < $sb ? -1 : 1;
        });
        return array_values($actions);
    }

    /**
     * Traverse a leg: execute all its actions in sort_order and return results.
     *
     * No framework-specific hooks are dispatched here. The caller is
     * responsible for emitting framework events (e.g. FA's
     * hook_invoke_all('before_<entity>_<action>', ...)).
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
     * @return array ['leg_id'=>int, 'from'=>string, 'to'=>string,
     *   'actions_executed'=>int, 'errors'=>string[], 'action_results'=>array]
     */
    public function traverseLeg(
        WorkflowLeg $leg,
        WorkflowDefinition $definition,
        $fromState,
        $toState,
        $entityType,
        $entityId,
        array $entity,
        array $oldEntity = null,
        array $context = null
    ) {
        $result = array(
            'leg_id'         => $leg->id,
            'from'           => $fromState,
            'to'             => $toState,
            'actions_executed' => 0,
            'errors'         => array(),
            'action_results' => array(),
        );

        $actions = $this->getActionsForLeg($leg->id);

        foreach ($actions as $action) {
            $actionName = isset($action->name) ? $action->name : ($action->actionType ?? 'unknown');

            // Execute the action
            $executed = false;
            try {
                if ($action instanceof WorkflowLegAction) {
                    $tmpAction = new WorkflowAction();
                    $tmpAction->id        = $action->id;
                    $tmpAction->name      = $action->name;
                    $tmpAction->actionType = $action->actionType;
                    $tmpAction->actionConfig = $action->actionConfig;
                    $tmpAction->order     = $action->sortOrder;
                    $tmpAction->isActive  = $action->isActive;
                    $executed = $tmpAction->execute($entity, $context ?? array());
                } elseif ($action instanceof WorkflowAction) {
                    $executed = $action->execute($entity, $context ?? array());
                }
            } catch (\Throwable $e) {
                $result['errors'][] = 'Action ' . $actionName . ' (' . $action->actionType . ') threw: ' . $e->getMessage();
                $executed = false;
            }

            $result['actions_executed'] += (int) $executed;

            $result['action_results'][] = array(
                'action_id'   => $action->id,
                'action_name' => $actionName,
                'action_type' => $action->actionType,
                'executed'    => $executed,
            );
        }

        return $result;
    }

    /**
     * Get actions for a trigger (existing behavior).
     *
     * @param int $triggerId
     * @return WorkflowAction[]
     */
    private function getActionsForTrigger($triggerId)
    {
        return array_values(array_filter($this->legActions, function ($a) use ($triggerId) {
            return $a->legId === $triggerId && $a->isActive;
        }));
    }

    /**
     * Create a workflow definition from config (existing behavior).
     *
     * @param string $name
     * @param string $entityType
     * @param array $config
     * @return WorkflowDefinition
     */
    public function createWorkflowFromConfig($name, $entityType, array $config)
    {
        $workflow = new WorkflowDefinition();
        $workflow->name         = $name;
        $workflow->entityType   = $entityType;
        $workflow->states       = isset($config['states']) ? (array) $config['states'] : array();
        $workflow->initialState = isset($config['initial_state'])
            ? $config['initial_state']
            : (isset($config['states'][0]) ? $config['states'][0] : null);
        $workflow->isActive     = true;

        foreach ($config['legs'] ?? array() as $legData) {
            $leg = new WorkflowLeg();
            $leg->definitionId = $workflow->id;
            $leg->fromState    = isset($legData['from_state']) ? $legData['from_state'] : '';
            $leg->toState      = isset($legData['to_state']) ? $legData['to_state'] : '';
            $leg->condition    = isset($legData['condition']) ? $legData['condition'] : null;
            $leg->isActive     = isset($legData['is_active']) ? (bool) $legData['is_active'] : true;

            $workflow->legs[] = $leg;

            foreach ($legData['actions'] ?? array() as $actionData) {
                $action = new WorkflowLegAction();
                $action->legId       = $leg->id;
                $action->name        = isset($actionData['name']) ? $actionData['name'] : '';
                $action->actionType  = isset($actionData['type']) ? $actionData['type'] : 'update_field';
                $action->actionConfig = isset($actionData['config']) ? $actionData['config'] : array();
                $action->sortOrder   = isset($actionData['sort_order']) ? (int) $actionData['sort_order'] : 0;
                $action->isActive    = true;

                $workflow->actions[] = $action;
            }
        }

        return $workflow;
    }
}
