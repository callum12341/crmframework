<?php
class Validator {
    private $errors = [];
    
    public function validate($data, $rules) {
        $this->errors = [];
        
        foreach ($rules as $field => $ruleString) {
            $fieldRules = explode('|', $ruleString);
            $value = $data[$field] ?? null;
            
            foreach ($fieldRules as $rule) {
                $this->applyRule($field, $value, $rule, $data);
            }
        }
        
        return empty($this->errors);
    }
    
    private function applyRule($field, $value, $rule, $allData) {
        $parts = explode(':', $rule, 2);
        $ruleName = $parts[0];
        $parameter = $parts[1] ?? null;
        
        switch ($ruleName) {
            case 'required':
                if ($value === null || $value === '') {
                    $this->errors[$field][] = "{$field} is required";
                }
                break;
                
            case 'string':
                if ($value !== null && !is_string($value)) {
                    $this->errors[$field][] = "{$field} must be a string";
                }
                break;
                
            case 'email':
                if ($value !== null && !filter_var($value, FILTER_VALIDATE_EMAIL)) {
                    $this->errors[$field][] = "{$field} must be a valid email";
                }
                break;
                
            case 'max':
                if ($value !== null && strlen($value) > (int)$parameter) {
                    $this->errors[$field][] = "{$field} must not exceed {$parameter} characters";
                }
                break;
                
            case 'min':
                if ($value !== null && strlen($value) < (int)$parameter) {
                    $this->errors[$field][] = "{$field} must be at least {$parameter} characters";
                }
                break;
                
            case 'numeric':
                if ($value !== null && !is_numeric($value)) {
                    $this->errors[$field][] = "{$field} must be numeric";
                }
                break;
                
            case 'in':
                $allowedValues = explode(',', $parameter);
                if ($value !== null && !in_array($value, $allowedValues)) {
                    $this->errors[$field][] = "{$field} must be one of: " . implode(', ', $allowedValues);
                }
                break;
                
            case 'date':
                if ($value !== null && !strtotime($value)) {
                    $this->errors[$field][] = "{$field} must be a valid date";
                }
                break;
                
            case 'unique':
                // Format: unique:table,column
                $params = explode(',', $parameter);
                $table = $params[0];
                $column = $params[1] ?? $field;
                
                if ($value !== null) {
                    $db = Database::getInstance();
                    $existing = $db->fetch("SELECT id FROM {$table} WHERE {$column} = ?", [$value]);
                    if ($existing) {
                        $this->errors[$field][] = "{$field} already exists";
                    }
                }
                break;
        }
    }
    
    public function getErrors() {
        return $this->errors;
    }
}

// Utility function for audit logging
function logAudit($userId, $action, $tableName, $recordId, $oldValues, $newValues) {
    try {
        $db = Database::getInstance();
        $sql = 'INSERT INTO audit_log (user_id, action, table_name, record_id, old_values, new_values, ip_address, user_agent) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)';
        
        $params = [
            $userId,
            $action,
            $tableName,
            $recordId,
            $oldValues ? json_encode($oldValues) : null,
            $newValues ? json_encode($newValues) : null,
            $_SERVER['REMOTE_ADDR'] ?? 'unknown',
            $_SERVER['HTTP_USER_AGENT'] ?? 'unknown'
        ];
        
        $db->execute($sql, $params);
    } catch (Exception $e) {
        error_log('Audit log failed: ' . $e->getMessage());
    }
}
