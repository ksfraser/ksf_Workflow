<?php

declare(strict_types=1);

namespace Ksfraser\Workflow\Entity;

/**
 * WorkflowLegAction — an ordered action attached to a WorkflowLeg.
 *
 * Multiple actions can belong to one leg; they execute in sort_order.
 * actionType maps to the built-in handlers in WorkflowAction
 * (update_field, set_field, calculate, create_record, trigger_event,
 * send_email, assign_to, add_note, webhook, http_request, condition,
 * load_record, load_related, chain).
 *
 * PHP 7.3 compatible.
 *
 * @package Ksfraser\Workflow\Entity
 * @since   2.0.0
 */
class WorkflowLegAction
{
    /** @var int|null */
    public $id = null;

    /** @var int|null */
    public $legId = null;

    /** @var string|null */
    public $name = null;

    /** @var string|null */
    public $actionType = null;

    /** @var array|null */
    public $actionConfig = null;

    /** @var int */
    public $sortOrder = 0;

    /** @var bool */
    public $isActive = true;

    /** @var string|null */
    public $createdAt = null;

    /** @var string|null */
    public $updatedAt = null;

    /**
     * @return array
     */
    public function toArray(): array
    {
        return array(
            'id'          => $this->id,
            'leg_id'      => $this->legId,
            'name'        => $this->name,
            'action_type' => $this->actionType,
            'action_config' => $this->actionConfig,
            'sort_order'  => $this->sortOrder,
            'is_active'   => $this->isActive,
            'created_at'  => $this->createdAt,
            'updated_at'  => $this->updatedAt,
        );
    }

    /**
     * @param array $data
     * @return self
     */
    public static function fromArray(array $data): self
    {
        $action = new self();
        $action->id        = isset($data['id']) ? (int) $data['id'] : null;
        $action->legId     = isset($data['leg_id']) ? (int) $data['leg_id'] : null;
        $action->name      = isset($data['name']) ? (string) $data['name'] : null;
        $action->actionType= isset($data['action_type']) ? (string) $data['action_type'] : null;
        $action->actionConfig = isset($data['action_config']) ? $data['action_config'] : null;
        $action->sortOrder = isset($data['sort_order']) ? (int) $data['sort_order'] : 0;
        $action->isActive  = isset($data['is_active']) ? (bool) $data['is_active'] : true;
        $action->createdAt = isset($data['created_at']) ? (string) $data['created_at'] : null;
        $action->updatedAt = isset($data['updated_at']) ? (string) $data['updated_at'] : null;
        return $action;
    }
}
