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
 * PHP 8.1 compatible.
 *
 * @package Ksfraser\Workflow\Entity
 * @since   2.0.0
 */
class WorkflowLegAction
{
    public ?int $id = null;
    public ?int $legId = null;
    public ?string $name = null;
    public ?string $actionType = null;
    /** @var array|null */
    public ?array $actionConfig = null;
    public int $sortOrder = 0;
    public bool $isActive = true;
    public ?string $createdAt = null;
    public ?string $updatedAt = null;

    public function toArray(): array
    {
        return [
            'id'          => $this->id,
            'leg_id'      => $this->legId,
            'name'        => $this->name,
            'action_type' => $this->actionType,
            'action_config' => $this->actionConfig,
            'sort_order'  => $this->sortOrder,
            'is_active'   => $this->isActive,
            'created_at'  => $this->createdAt,
            'updated_at'  => $this->updatedAt,
        ];
    }

    public static function fromArray(array $data): self
    {
        $action = new self();
        $action->id        = $data['id'] ?? null;
        $action->legId     = $data['leg_id'] ?? null;
        $action->name      = $data['name'] ?? null;
        $action->actionType= $data['action_type'] ?? null;
        $action->actionConfig = $data['action_config'] ?? null;
        $action->sortOrder = $data['sort_order'] ?? 0;
        $action->isActive  = $data['is_active'] ?? true;
        $action->createdAt = $data['created_at'] ?? null;
        $action->updatedAt = $data['updated_at'] ?? null;
        return $action;
    }
}
