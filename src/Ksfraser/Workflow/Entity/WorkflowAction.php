<?php

declare(strict_types=1);

namespace Ksfraser\Workflow\Entity;

/**
 * WorkflowAction — an action executed as part of a workflow.
 *
 * PHP 7.3 compatible.
 *
 * @package Ksfraser\Workflow\Entity
 * @since   2.0.0
 */
class WorkflowAction
{
    /** @var int|null */
    public $id = null;

    /** @var int|null */
    public $triggerId = null;

    /** @var string|null */
    public $name = null;

    /** @var string|null */
    public $actionType = null;

    /** @var mixed|null */
    public $actionConfig = null;

    /** @var int */
    public $order = 0;

    /** @var array|null */
    public $workingEntity = null;

    /** @var bool */
    public $isActive = true;

    /** @var string|null */
    public $createdAt = null;

    /** @var string|null */
    public $updatedAt = null;

    /**
     * @return array<string,string>
     */
    public static function getValidActionTypes(): array
    {
        return array(
            'update_field',
            'set_field',
            'calculate',
            'create_record',
            'trigger_event',
            'send_email',
            'assign_to',
            'add_note',
            'webhook',
            'http_request',
            'condition',
            'load_record',
            'load_related',
            'chain',
        );
    }

    /**
     * @return array<string,string>
     */
    public static function getBuiltInFunctions(): array
    {
        return array(
            'sum',
            'avg',
            'count',
            'min',
            'max',
            'concat',
            'date_add',
            'date_diff',
            'days_between',
            'business_days',
            'round',
            'floor',
            'ceiling',
            'currency_convert',
        );
    }

    /**
     * @param array &$entity
     * @param array|null $context
     * @return bool
     */
    public function execute(array &$entity, ?array $context = null)
    {
        if (!$this->isActive) {
            return false;
        }

        if (!$this->actionConfig) {
            return false;
        }

        $config = is_array($this->actionConfig)
            ? $this->actionConfig
            : json_decode($this->actionConfig, true) ?? array();

        $this->workingEntity = &$entity;

        $type = $this->actionType;

        if ($type === 'update_field') {
            return $this->executeUpdateField($entity, $config);
        }
        if ($type === 'set_field') {
            return $this->executeSetField($entity, $config);
        }
        if ($type === 'calculate') {
            return $this->executeCalculate($entity, $config);
        }
        if ($type === 'create_record') {
            return $this->executeCreateRecord($config, $context);
        }
        if ($type === 'trigger_event') {
            return $this->executeTriggerEvent($config, $entity);
        }
        if ($type === 'send_email') {
            return $this->executeSendEmail($config, $entity);
        }
        if ($type === 'assign_to') {
            return $this->executeAssignTo($entity, $config);
        }
        if ($type === 'add_note') {
            return $this->executeAddNote($config, $entity);
        }
        if ($type === 'webhook') {
            return $this->executeWebhook($config, $entity);
        }
        if ($type === 'http_request') {
            return $this->executeHttpRequest($config, $entity);
        }
        if ($type === 'condition') {
            return $this->executeCondition($entity, $config);
        }
        if ($type === 'load_record') {
            return $this->executeLoadRecord($config, $entity, $context);
        }
        if ($type === 'load_related') {
            return $this->executeLoadRelated($config, $entity, $context);
        }
        if ($type === 'chain') {
            return $this->executeChain($config, $entity, $context);
        }

        return false;
    }

    private function executeUpdateField(array &$entity, array $config)
    {
        $field = isset($config['field']) ? $config['field'] : null;
        $value = isset($config['value']) ? $config['value'] : null;

        if ($field) {
            $entity[$field] = $value;
            return true;
        }
        return false;
    }

    private function executeSetField(array &$entity, array $config)
    {
        return $this->executeUpdateField($entity, $config);
    }

    private function executeCalculate(array &$entity, array $config)
    {
        $targetField = isset($config['target_field']) ? $config['target_field'] : null;
        $expression = isset($config['expression']) ? $config['expression'] : null;

        if (!$targetField || !$expression) {
            return false;
        }

        $value = $this->evaluateExpression($expression, $entity);
        $entity[$targetField] = $value;

        return true;
    }

    private function evaluateExpression(string $expression, array $entity)
    {
        foreach ($entity as $key => $val) {
            $expression = str_replace('{' . $key . '}', (string) $val, $expression);
        }

        if (preg_match('/^{.*}$/', trim($expression))) {
            $expression = trim($expression, '{}');
            if (is_numeric($expression)) {
                return $expression;
            }
        }

        if (strpos($expression, '*') !== false
            || strpos($expression, '/') !== false
            || strpos($expression, '+') !== false
            || strpos($expression, '-') !== false) {
            try {
                return eval('return ' . $expression . ';');
            } catch (\Throwable $e) {
                return $expression;
            }
        }

        return $expression;
    }

    private function callBuiltIn(string $func, string $expression, array $entity)
    {
        switch ($func) {
            case 'sum':
                return array_sum(array_map('floatval', $entity));
            case 'count':
                return count($entity);
            case 'round':
                return round((float) (isset($entity['value']) ? $entity['value'] : 0));
            case 'floor':
                return floor((float) (isset($entity['value']) ? $entity['value'] : 0));
            case 'ceiling':
                return ceil((float) (isset($entity['value']) ? $entity['value'] : 0));
            default:
                return null;
        }
    }

    private function executeCreateRecord(array $config, ?array $context)
    {
        return true;
    }

    private function executeTriggerEvent(array $config, array $entity)
    {
        return true;
    }

    private function executeSendEmail(array $config, array $entity)
    {
        return true;
    }

    private function executeAssignTo(array &$entity, array $config)
    {
        $field = isset($config['target_field']) ? $config['target_field'] : 'assigned_to';
        $entity[$field] = isset($config['user_id']) ? $config['user_id'] : null;
        return true;
    }

    private function executeAddNote(array $config, array $entity)
    {
        return true;
    }

    private function executeWebhook(array $config, array $entity)
    {
        return true;
    }

    private function executeHttpRequest(array $config, array $entity)
    {
        return true;
    }

    private function executeCondition(array &$entity, array $config)
    {
        return true;
    }

    private function executeLoadRecord(array $config, array $entity, ?array $context = null)
    {
        $entityType = isset($config['entity_type']) ? $config['entity_type'] : null;
        $entityId = isset($config['entity_id']) ? $config['entity_id'] : null;
        $targetField = isset($config['target_field']) ? $config['target_field'] : 'loaded_record';

        if (!$entityType || !$entityId) {
            $entityId = isset($entity['id']) ? $entity['id'] : null;
        }

        if ($entityId) {
            $this->workingEntity[$targetField] = array(
                'type' => $entityType,
                'id' => $entityId,
                'loaded' => true,
            );
            $entity[$targetField] = $this->workingEntity[$targetField];
            return true;
        }

        return false;
    }

    private function executeLoadRelated(array $config, array $entity, ?array $context = null)
    {
        $relation = isset($config['relation']) ? $config['relation'] : null;
        $sourceField = isset($config['source_field']) ? $config['source_field'] : 'debtor_no';
        $targetField = isset($config['target_field']) ? $config['target_field'] : 'related_record';

        $relatedId = isset($entity[$sourceField]) ? $entity[$sourceField] : null;

        if ($relatedId) {
            $this->workingEntity[$targetField] = array(
                'relation' => $relation,
                'id' => $relatedId,
                'loaded' => true,
            );
            $entity[$targetField] = $this->workingEntity[$targetField];
            return true;
        }

        return false;
    }

    private function executeChain(array $config, array $entity, ?array $context = null)
    {
        $actions = isset($config['actions']) ? $config['actions'] : array();

        if (empty($actions)) {
            return false;
        }

        $allSuccess = true;

        foreach ($actions as $actionConfig) {
            $actionType = isset($actionConfig['type']) ? $actionConfig['type'] : null;
            $actionValue = isset($actionConfig['value']) ? $actionConfig['value'] : null;

            switch ($actionType) {
                case 'update_field':
                    $field = isset($actionConfig['field']) ? $actionConfig['field'] : null;
                    if ($field) {
                        $this->workingEntity[$field] = $actionValue;
                        $entity[$field] = $actionValue;
                    }
                    break;

                case 'load_record':
                    $entityType = isset($actionConfig['entity_type']) ? $actionConfig['entity_type'] : null;
                    $entityId = isset($actionConfig['entity_id']) ? $actionConfig['entity_id'] : null;
                    $targetField = isset($actionConfig['target_field']) ? $actionConfig['target_field'] : 'loaded_record';
                    if ($entityId) {
                        $this->workingEntity[$targetField] = array(
                            'type' => $entityType,
                            'id' => $entityId,
                        );
                        $entity[$targetField] = $this->workingEntity[$targetField];
                    }
                    break;

                case 'calculate':
                    $targetField = isset($actionConfig['target_field']) ? $actionConfig['target_field'] : null;
                    $expression = isset($actionConfig['expression']) ? $actionConfig['expression'] : null;
                    if ($targetField && $expression) {
                        foreach ($entity as $key => $val) {
                            $valStr = is_scalar($val) ? (string) $val : json_encode($val);
                            $expression = str_replace('{' . $key . '}', $valStr, $expression);
                        }
                        $result = eval('return ' . $expression . ';') ?? 0;
                        $this->workingEntity[$targetField] = $result;
                        $entity[$targetField] = $result;
                    }
                    break;

                case 'set_field':
                    $field = isset($actionConfig['field']) ? $actionConfig['field'] : null;
                    if ($field) {
                        $this->workingEntity[$field] = isset($actionConfig['value']) ? $actionConfig['value'] : null;
                        $entity[$field] = $this->workingEntity[$field];
                    }
                    break;

                default:
                    $allSuccess = false;
            }
        }

        return $allSuccess;
    }

    /**
     * @return array
     */
    public function toArray(): array
    {
        return array(
            'id'             => $this->id,
            'trigger_id'     => $this->triggerId,
            'name'           => $this->name,
            'action_type'    => $this->actionType,
            'action_config'  => is_string($this->actionConfig) ? $this->actionConfig : json_encode($this->actionConfig),
            'order'          => $this->order,
            'is_active'      => $this->isActive,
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
        $action = new self();
        $action->id           = isset($data['id']) ? (int) $data['id'] : null;
        $action->triggerId    = isset($data['trigger_id']) ? (int) $data['trigger_id'] : null;
        $action->name         = isset($data['name']) ? (string) $data['name'] : null;
        $action->actionType   = isset($data['action_type']) ? (string) $data['action_type'] : null;
        $action->actionConfig = isset($data['action_config']) ? $data['action_config'] : null;
        $action->order        = isset($data['order']) ? (int) $data['order'] : 0;
        $action->isActive     = isset($data['is_active']) ? (bool) $data['is_active'] : true;
        $action->createdAt    = isset($data['created_at']) ? (string) $data['created_at'] : null;
        $action->updatedAt    = isset($data['updated_at']) ? (string) $data['updated_at'] : null;
        return $action;
    }
}
