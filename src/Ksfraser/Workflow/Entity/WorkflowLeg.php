<?php

declare(strict_types=1);

namespace Ksfraser\Workflow\Entity;

/**
 * WorkflowLeg — a single transition leg within a workflow definition.
 *
 * A leg is a reusable, independently-stored row:
 *   from_state → to_state  +  condition JSON  +  active flag
 *
 * Each leg owns an ordered list of actions (WorkflowLegAction) that fire
 * in sort_order when the leg is traversed. Multiple actions per leg
 * means a single state change can branch into several side-effects
 * without duplicating the workflow definition.
 *
 * PHP 7.3 compatible.
 *
 * @package Ksfraser\Workflow\Entity
 * @since   2.0.0
 */
class WorkflowLeg
{
    /** @var int|null */
    public $id = null;

    /** @var int|null */
    public $definitionId = null;

    /** @var string|null */
    public $fromState = null;

    /** @var string|null */
    public $toState = null;

    /** @var array|null Condition JSON decoded; empty array = always match */
    public $condition = array();

    /** @var bool */
    public $isActive = true;

    /** @var string|null */
    public $createdAt = null;

    /** @var string|null */
    public $updatedAt = null;

    /**
     * @param array $entity
     * @param array|null $oldEntity
     * @return bool
     */
    public function matches(array $entity, ?array $oldEntity = null)
    {
        if (!$this->isActive) {
            return false;
        }
        if (empty($this->condition)) {
            return true;
        }

        $op    = isset($this->condition['op']) ? $this->condition['op'] : 'and';
        $rules = isset($this->condition['rules']) ? $this->condition['rules'] : array();

        if (empty($rules)) {
            return true;
        }

        $results = array();
        foreach ($rules as $rule) {
            $field    = isset($rule['field']) ? $rule['field'] : null;
            $operator = isset($rule['operator']) ? $rule['operator'] : 'equals';
            $value    = isset($rule['value']) ? $rule['value'] : null;
            $oldValue = isset($oldEntity[$field]) ? $oldEntity[$field] : null;
            $newValue = isset($entity[$field]) ? $entity[$field] : null;

            $results[] = self::evaluateOperator($operator, $newValue, $oldValue, $value);
        }

        return $op === 'or' ? in_array(true, $results, true) : !in_array(false, $results, true);
    }

    private static function evaluateOperator($op, $newValue, $oldValue, $ruleValue)
    {
        switch ($op) {
            case 'equals':
                return $newValue == $ruleValue;
            case 'not_equals':
                return $newValue != $ruleValue;
            case 'contains':
                return is_string($newValue) && is_string($ruleValue)
                    && strpos($newValue, $ruleValue) !== false;
            case 'not_contains':
                return is_string($newValue) && is_string($ruleValue)
                    && strpos($newValue, $ruleValue) === false;
            case 'starts_with':
                return is_string($newValue) && is_string($ruleValue)
                    && substr($newValue, 0, strlen($ruleValue)) === $ruleValue;
            case 'ends_with':
                return is_string($newValue) && is_string($ruleValue)
                    && substr($newValue, -strlen($ruleValue)) === $ruleValue;
            case 'greater_than':
                return is_numeric($newValue) && is_numeric($ruleValue)
                    && $newValue > $ruleValue;
            case 'less_than':
                return is_numeric($newValue) && is_numeric($ruleValue)
                    && $newValue < $ruleValue;
            case 'greater_eq':
                return is_numeric($newValue) && is_numeric($ruleValue)
                    && $newValue >= $ruleValue;
            case 'less_eq':
                return is_numeric($newValue) && is_numeric($ruleValue)
                    && $newValue <= $ruleValue;
            case 'is_empty':
                return empty($newValue);
            case 'is_not_empty':
                return !empty($newValue);
            case 'changes':
                return $newValue != $oldValue;
            case 'changes_from':
                return $oldValue == $ruleValue && $newValue != $ruleValue;
            case 'changes_to':
                return $newValue == $ruleValue && $newValue != $oldValue;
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
            'id'           => $this->id,
            'definition_id' => $this->definitionId,
            'from_state'   => $this->fromState,
            'to_state'    => $this->toState,
            'condition'   => $this->condition,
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
        $leg = new self();
        $leg->id           = isset($data['id']) ? (int) $data['id'] : null;
        $leg->definitionId = isset($data['definition_id']) ? (int) $data['definition_id'] : null;
        $leg->fromState    = isset($data['from_state']) ? (string) $data['from_state'] : null;
        $leg->toState      = isset($data['to_state']) ? (string) $data['to_state'] : null;
        $leg->condition    = isset($data['condition']) ? (array) $data['condition'] : array();
        $leg->isActive     = isset($data['is_active']) ? (bool) $data['is_active'] : true;
        $leg->createdAt    = isset($data['created_at']) ? (string) $data['created_at'] : null;
        $leg->updatedAt    = isset($data['updated_at']) ? (string) $data['updated_at'] : null;
        return $leg;
    }
}
