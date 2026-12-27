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
 * PHP 8.1 compatible.
 *
 * @package Ksfraser\Workflow\Entity
 * @since   2.0.0
 */
class WorkflowLeg
{
    public ?int $id = null;
    public ?int $definitionId = null;
    public ?string $fromState = null;
    public ?string $toState = null;
    /** @var array|null Condition JSON decoded; null = always match */
    public array $condition = [];
    public bool $isActive = true;
    public ?string $createdAt = null;
    public ?string $updatedAt = null;

    public function matches(array $entity, ?array $oldEntity = null): bool
    {
        if (!$this->isActive) {
            return false;
        }
        if (empty($this->condition)) {
            return true;
        }

        $op    = $this->condition['op'] ?? 'and';
        $rules = $this->condition['rules'] ?? [];

        if (empty($rules)) {
            return true;
        }

        $results = [];
        foreach ($rules as $rule) {
            $field    = $rule['field'] ?? null;
            $operator = $rule['operator'] ?? 'equals';
            $value    = $rule['value'] ?? null;
            $oldValue = $oldEntity[$field] ?? null;
            $newValue = $entity[$field] ?? null;

            $results[] = self::evaluateOperator($operator, $newValue, $oldValue, $value);
        }

        return $op === 'or' ? in_array(true, $results, true) : !in_array(false, $results, true);
    }

    private static function evaluateOperator(string $op, mixed $newValue, mixed $oldValue, mixed $ruleValue): bool
    {
        return match ($op) {
            'equals'       => $newValue == $ruleValue,
            'not_equals'   => $newValue != $ruleValue,
            'contains'     => is_string($newValue) && is_string($ruleValue) && strpos($newValue, $ruleValue) !== false,
            'not_contains' => is_string($newValue) && is_string($ruleValue) && strpos($newValue, $ruleValue) === false,
            'starts_with'  => is_string($newValue) && is_string($ruleValue) && str_starts_with($newValue, $ruleValue),
            'ends_with'    => is_string($newValue) && is_string($ruleValue) && str_ends_with($newValue, $ruleValue),
            'greater_than' => is_numeric($newValue) && is_numeric($ruleValue) && $newValue > $ruleValue,
            'less_than'    => is_numeric($newValue) && is_numeric($ruleValue) && $newValue < $ruleValue,
            'greater_eq'   => is_numeric($newValue) && is_numeric($ruleValue) && $newValue >= $ruleValue,
            'less_eq'      => is_numeric($newValue) && is_numeric($ruleValue) && $newValue <= $ruleValue,
            'is_empty'     => empty($newValue),
            'is_not_empty' => !empty($newValue),
            'changes'      => $newValue != $oldValue,
            'changes_from' => $oldValue == $ruleValue && $newValue != $ruleValue,
            'changes_to'   => $newValue == $ruleValue && $newValue != $oldValue,
            default        => false,
        };
    }

    public function toArray(): array
    {
        return [
            'id'          => $this->id,
            'definition_id' => $this->definitionId,
            'from_state'  => $this->fromState,
            'to_state'    => $this->toState,
            'condition'   => $this->condition,
            'is_active'   => $this->isActive,
            'created_at'  => $this->createdAt,
            'updated_at'  => $this->updatedAt,
        ];
    }

    public static function fromArray(array $data): self
    {
        $leg = new self();
        $leg->id           = $data['id'] ?? null;
        $leg->definitionId = $data['definition_id'] ?? null;
        $leg->fromState    = $data['from_state'] ?? null;
        $leg->toState      = $data['to_state'] ?? null;
        $leg->condition    = $data['condition'] ?? [];
        $leg->isActive     = $data['is_active'] ?? true;
        $leg->createdAt    = $data['created_at'] ?? null;
        $leg->updatedAt    = $data['updated_at'] ?? null;
        return $leg;
    }
}
