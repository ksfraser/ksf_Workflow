<?php

declare(strict_types=1);

namespace Ksfraser\Workflow\Events;

/**
 * Fired when a workflow trigger is evaluated and matched.
 */
class WorkflowTriggeredEvent
{
    public const NAME = 'workflow.triggered';

    private $triggerId;
    private $entityType;
    private $entityId;

    public function __construct($triggerId, $entityType, $entityId)
    {
        $this->triggerId = $triggerId;
        $this->entityType = $entityType;
        $this->entityId = $entityId;
    }

    public function getTriggerId()
    {
        return $this->triggerId;
    }

    public function getEntityType()
    {
        return $this->entityType;
    }

    public function getEntityId()
    {
        return $this->entityId;
    }
}

/**
 * Fired when a workflow leg action executes.
 */
class WorkflowActionExecutedEvent
{
    public const NAME = 'workflow.action_executed';

    private $actionId;
    private $actionType;
    private $success;

    public function __construct($actionId, $actionType, $success)
    {
        $this->actionId = $actionId;
        $this->actionType = $actionType;
        $this->success = $success;
    }

    public function getActionId()
    {
        return $this->actionId;
    }

    public function getActionType()
    {
        return $this->actionType;
    }

    public function isSuccess()
    {
        return $this->success;
    }
}

/**
 * Fired when a workflow leg is traversed (state transition).
 *
 * Framework consumers (e.g. ksf_FA_Workflow) listen for this event and
 * dispatch framework-specific hooks such as
 * before_<entityType>_<action> / after_<entityType>_<action>.
 */
class WorkflowLegTransitionedEvent
{
    public const NAME = 'workflow.leg_transitioned';

    private $legId;
    private $definitionName;
    private $fromState;
    private $toState;
    private $entityType;
    private $entityId;
    /** @var array<int, array> Results of each action fired on the leg */
    private $actionResults = array();

    public function __construct(
        $legId,
        $definitionName,
        $fromState,
        $toState,
        $entityType,
        $entityId,
        array $actionResults = array()
    ) {
        $this->legId = $legId;
        $this->definitionName = $definitionName;
        $this->fromState = $fromState;
        $this->toState = $toState;
        $this->entityType = $entityType;
        $this->entityId = $entityId;
        $this->actionResults = $actionResults;
    }

    public function getLegId()
    {
        return $this->legId;
    }

    public function getDefinitionName()
    {
        return $this->definitionName;
    }

    public function getFromState()
    {
        return $this->fromState;
    }

    public function getToState()
    {
        return $this->toState;
    }

    public function getEntityType()
    {
        return $this->entityType;
    }

    public function getEntityId()
    {
        return $this->entityId;
    }

    /** @return array<int, array> */
    public function getActionResults()
    {
        return $this->actionResults;
    }
}
