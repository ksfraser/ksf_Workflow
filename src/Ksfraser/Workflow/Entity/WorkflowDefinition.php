<?php

declare(strict_types=1);

namespace Ksfraser\Workflow\Entity;

/**
 * WorkflowDefinition — a named state machine for an entity type.
 *
 * PHP 7.3 compatible.
 *
 * @package Ksfraser\Workflow\Entity
 * @since   2.0.0
 */
class WorkflowDefinition
{
    /** @var int|null */
    public $id = null;

    /** @var string|null */
    public $name = null;

    /** @var string|null */
    public $entityType = null;

    /** @var array<string> */
    public $states = array();

    /** @var string|null */
    public $initialState = null;

    /** @var bool */
    public $isActive = true;

    /** @var string|null */
    public $createdAt = null;

    /** @var string|null */
    public $updatedAt = null;

    /**
     * @param string $state
     * @return bool
     */
    public function hasState($state)
    {
        return in_array($state, $this->states, true);
    }

    /**
     * @return array
     */
    public function toArray(): array
    {
        return array(
            'id'            => $this->id,
            'name'          => $this->name,
            'entity_type'   => $this->entityType,
            'states'        => $this->states,
            'initial_state' => $this->initialState,
            'is_active'     => $this->isActive,
            'created_at'    => $this->createdAt,
            'updated_at'    => $this->updatedAt,
        );
    }

    /**
     * @param array $data
     * @return self
     */
    public static function fromArray(array $data): self
    {
        $def = new self();
        $def->id           = isset($data['id']) ? (int) $data['id'] : null;
        $def->name         = isset($data['name']) ? (string) $data['name'] : null;
        $def->entityType   = isset($data['entity_type']) ? (string) $data['entity_type'] : null;
        $def->states       = isset($data['states']) ? (array) $data['states'] : array();
        $def->initialState = isset($data['initial_state']) ? (string) $data['initial_state'] : null;
        $def->isActive     = isset($data['is_active']) ? (bool) $data['is_active'] : true;
        $def->createdAt    = isset($data['created_at']) ? (string) $data['created_at'] : null;
        $def->updatedAt    = isset($data['updated_at']) ? (string) $data['updated_at'] : null;
        return $def;
    }
}
