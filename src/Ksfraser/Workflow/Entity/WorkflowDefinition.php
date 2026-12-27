<?php

declare(strict_types=1);

namespace Ksfraser\Workflow\Entity;

/**
 * WorkflowDefinition — a named state machine for an entity type.
 *
 * Holds the list of valid states and the initial state. Legs
 * (WorkflowLeg) define transitions between states; each leg owns an
 * ordered list of actions (WorkflowLegAction) that fire when the leg
 * is traversed.
 *
 * PHP 8.1 compatible.
 *
 * @package Ksfraser\Workflow\Entity
 * @since   2.0.0
 */
class WorkflowDefinition
{
    public ?int $id = null;
    public ?string $name = null;
    public ?string $entityType = null;
    /** @var array<string> Valid state keys */
    public array $states = [];
    public ?string $initialState = null;
    public bool $isActive = true;
    public ?string $createdAt = null;
    public ?string $updatedAt = null;

    public function hasState(string $state): bool
    {
        return in_array($state, $this->states, true);
    }

    public function toArray(): array
    {
        return [
            'id'            => $this->id,
            'name'          => $this->name,
            'entity_type'   => $this->entityType,
            'states'        => $this->states,
            'initial_state' => $this->initialState,
            'is_active'     => $this->isActive,
            'created_at'    => $this->createdAt,
            'updated_at'    => $this->updatedAt,
        ];
    }

    public static function fromArray(array $data): self
    {
        $def = new self();
        $def->id           = $data['id'] ?? null;
        $def->name         = $data['name'] ?? null;
        $def->entityType   = $data['entity_type'] ?? null;
        $def->states       = $data['states'] ?? [];
        $def->initialState = $data['initial_state'] ?? null;
        $def->isActive     = $data['is_active'] ?? true;
        $def->createdAt    = $data['created_at'] ?? null;
        $def->updatedAt    = $data['updated_at'] ?? null;
        return $def;
    }
}
