<?php

declare(strict_types=1);

namespace Ksfraser\Workflow\Entity;

/**
 * WorkflowTrigger — a condition that fires a workflow.
 *
 * PHP 7.3 compatible.
 *
 * @package Ksfraser\Workflow\Entity
 * @since   2.0.0
 */
class WorkflowTrigger
{
    /** @var int|null */
    public $id = null;

    /** @var string|null */
    public $name = null;

    /** @var string|null */
    public $entityType = null;

    /** @var string|null */
    public $fieldName = null;

    /** @var string */
    public $operator = 'equals';

    /** @var string|null */
    public $fieldValue = null;

    /** @var string */
    public $triggerType = 'on_save';

    /** @var bool */
    public $isActive = true;

    /** @var int|null */
    public $priority = 0;

    /** @var string|null */
    public $createdAt = null;

    /** @var string|null */
    public $updatedAt = null;

    /**
     * @return array<string,string>
     */
    public static function getValidOperators(): array
    {
        return array(
            'equals',
            'not_equals',
            'contains',
            'not_contains',
            'starts_with',
            'ends_with',
            'greater_than',
            'less_than',
            'is_empty',
            'is_not_empty',
            'changes',
            'changes_from',
        );
    }

    /**
     * @return array<string,string>
     */
    public static function getValidTriggerTypes(): array
    {
        return array(
            'on_save',
            'on_create',
            'on_update',
            'on_delete',
            'on_field_change',
            'scheduled',
        );
    }

    /**
     * @return array<string,string>
     */
    public static function getValidEntityTypes(): array
    {
        return array(
            'debtor',
            'contact',
            'opportunity',
            'ticket',
            'lead',
            'quote',
            'invoice',
            'order',
            'call_log',
        );
    }

    /**
     * @param array $entity
     * @param array|null $oldEntity
     * @return bool
     */
    public function evaluate(array $entity, ?array $oldEntity = null)
    {
        if (!$this->isActive) {
            return false;
        }

        $currentValue = isset($entity[$this->fieldName]) ? $entity[$this->fieldName] : null;
        $oldValue = isset($oldEntity[$this->fieldName]) ? $oldEntity[$this->fieldName] : null;

        switch ($this->operator) {
            case 'equals':
                return $currentValue == $this->fieldValue;
            case 'not_equals':
                return $currentValue != $this->fieldValue;
            case 'contains':
                return is_string($currentValue) && is_string($this->fieldValue)
                    && strpos($currentValue, $this->fieldValue) !== false;
            case 'not_contains':
                return is_string($currentValue) && is_string($this->fieldValue)
                    && strpos($currentValue, $this->fieldValue) === false;
            case 'starts_with':
                return is_string($currentValue) && is_string($this->fieldValue)
                    && substr($currentValue, 0, strlen($this->fieldValue)) === $this->fieldValue;
            case 'ends_with':
                return is_string($currentValue) && is_string($this->fieldValue)
                    && substr($currentValue, -strlen($this->fieldValue)) === $this->fieldValue;
            case 'greater_than':
                return is_numeric($currentValue) && is_numeric($this->fieldValue)
                    && $currentValue > $this->fieldValue;
            case 'less_than':
                return is_numeric($currentValue) && is_numeric($this->fieldValue)
                    && $currentValue < $this->fieldValue;
            case 'is_empty':
                return empty($currentValue);
            case 'is_not_empty':
                return !empty($currentValue);
            case 'changes':
                return $currentValue != $oldValue;
            case 'changes_from':
                return $oldValue == $this->fieldValue && $currentValue != $this->fieldValue;
            default:
                return false;
        }
    }

    /**
     * @return array
     */
    public function toArray(): array
    {
        return array(
            'id'             => $this->id,
            'name'           => $this->name,
            'entity_type'    => $this->entityType,
            'field_name'     => $this->fieldName,
            'operator'       => $this->operator,
            'field_value'    => $this->fieldValue,
            'trigger_type'   => $this->triggerType,
            'is_active'      => $this->isActive,
            'priority'       => $this->priority,
            'created_at'     => $this->createdAt,
            'updated_at'     => $this->updatedAt,
        );
    }

    /**
     * @param array $data
     * @return self
     */
    public static function fromArray(array $data): self
    {
        $trigger = new self();
        $trigger->id           = isset($data['id']) ? (int) $data['id'] : null;
        $trigger->name         = isset($data['name']) ? (string) $data['name'] : null;
        $trigger->entityType   = isset($data['entity_type']) ? (string) $data['entity_type'] : null;
        $trigger->fieldName    = isset($data['field_name']) ? (string) $data['field_name'] : null;
        $trigger->operator     = isset($data['operator']) ? (string) $data['operator'] : 'equals';
        $trigger->fieldValue   = isset($data['field_value']) ? (string) $data['field_value'] : null;
        $trigger->triggerType  = isset($data['trigger_type']) ? (string) $data['trigger_type'] : 'on_save';
        $trigger->isActive     = isset($data['is_active']) ? (bool) $data['is_active'] : true;
        $trigger->priority     = isset($data['priority']) ? (int) $data['priority'] : 0;
        $trigger->createdAt    = isset($data['created_at']) ? (string) $data['created_at'] : null;
        $trigger->updatedAt    = isset($data['updated_at']) ? (string) $data['updated_at'] : null;
        return $trigger;
    }
}
