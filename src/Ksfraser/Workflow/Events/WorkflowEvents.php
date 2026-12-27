<?php

declare(strict_types=1);

namespace Ksfraser\Workflow\Events;

use Ksfraser\Event\Event;

/**
 * Fired when a workflow trigger is evaluated and matched.
 */
class WorkflowTriggeredEvent extends Event
{
    public const NAME = 'workflow.triggered';

    private int $triggerId;
    private string $entityType;
    private int $entityId;

    public function __construct(int $triggerId, string $entityType, int $entityId)
    {
        $this->triggerId = $triggerId;
        $this->entityType = $entityType;
        $this->entityId = $entityId;
        parent::__construct(self::NAME);
    }

    public function getTriggerId(): int
    {
        return $this->triggerId;
    }

    public function getEntityType(): string
    {
        return $this->entityType;
    }

    public function getEntityId(): int
    {
        return $this->entityId;
    }
}

/**
 * Fired when a workflow leg action executes.
 */
class WorkflowActionExecutedEvent extends Event
{
    public const NAME = 'workflow.action_executed';

    private int $actionId;
    private string $actionType;
    private bool $success;

    public function __construct(int $actionId, string $actionType, bool $success)
    {
        $this->actionId = $actionId;
        $this->actionType = $actionType;
        $this->success = $success;
        parent::__construct(self::NAME);
    }

    public function getActionId(): int
    {
        return $this->actionId;
    }

    public function getActionType(): string
    {
        return $this->actionType;
    }

    public function isSuccess(): bool
    {
        return $this->success;
    }
}

/**
 * Fired when a workflow leg is traversed (state transition).
 *
 * Modules listen via hook_invoke_all('workflow.leg_transitioned', ...) or
 * via the event dispatcher. before_<action> / after_<action> module hooks
 * are resolved from the entity type + action name by the consuming module.
 */
class WorkflowLegTransitionedEvent extends Event
{
    public const NAME = 'workflow.leg_transitioned';

    private int $legId;
    private string $definitionName;
    private string $fromState;
    private string $toState;
    private string $entityType;
    private int $entityId;
    /** @var array<int, array> Results of each action fired on the leg */
    private array $actionResults = [];

    public function __construct(
        int $legId,
        string $definitionName,
        string $fromState,
        string $toState,
        string $entityType,
        int $entityId,
        array $actionResults = []
    ) {
        $this->legId = $legId;
        $this->definitionName = $definitionName;
        $this->fromState = $fromState;
        $this->toState = $toState;
        $this->entityType = $entityType;
        $this->entityId = $entityId;
        $this->actionResults = $actionResults;
        parent::__construct(self::NAME);
    }

    public function getLegId(): int
    {
        return $this->legId;
    }

    public function getDefinitionName(): string
    {
        return $this->definitionName;
    }

    public function getFromState(): string
    {
        return $this->fromState;
    }

    public function getToState(): string
    {
        return $this->toState;
    }

    public function getEntityType(): string
    {
        return $this->entityType;
    }

    public function getEntityId(): int
    {
        return $this->entityId;
    }

    /** @return array<int, array> */
    public function getActionResults(): array
    {
        return $this->actionResults;
    }
}

/**
 * Event name constants for module before/after action hooks.
 *
 * Modules register hooks named `before_<entityType>_<action>` and
 * `after_<entityType>_<action>` (e.g. `before_ticket_resolve`,
 * `after_ticket_resolve`). The workflow service dispatches these via
 * hook_invoke_all() so modules can react without knowing about the
 * workflow library.
 *
 * @package Ksfraser\Workflow\Events
 * @since 2.0.0
 */
final class WorkflowModuleHookNames
{
    /** Prefix for pre-action module hooks. */
    public const BEFORE_PREFIX = 'before_';

    /** Prefix for post-action module hooks. */
    public const AFTER_PREFIX = 'after_';

    /**
     * Build the before-action hook name for an entity type and action.
     *
     * @param string $entityType e.g. 'ticket', 'quote', 'lead'
     * @param string $action     e.g. 'resolve', 'accept', 'close'
     * @return string e.g. 'before_ticket_resolve'
     */
    public static function before(string $entityType, string $action): string
    {
        return self::BEFORE_PREFIX . strtolower($entityType) . '_' . strtolower($action);
    }

    /**
     * Build the after-action hook name for an entity type and action.
     *
     * @param string $entityType e.g. 'ticket', 'quote', 'lead'
     * @param string $action     e.g. 'resolve', 'accept', 'close'
     * @return string e.g. 'after_ticket_resolve'
     */
    public static function after(string $entityType, string $action): string
    {
        return self::AFTER_PREFIX . strtolower($entityType) . '_' . strtolower($action);
    }
}
