<?php
// FILE: /app/helpers/ValidationHelper.php

class ValidationHelper {
    protected $errors = [];
    protected $data = [];

    public function validate($data, $rules) {
        $this->data = $data;
        $this->errors = [];

        foreach ($rules as $field => $ruleSet) {
            $rulesArray = explode('|', $ruleSet);

            foreach ($rulesArray as $rule) {
                $this->applyRule($field, $rule);
            }
        }

        return empty($this->errors);
    }

    protected function applyRule($field, $rule) {
        $params = [];
        if (strpos($rule, ':') !== false) {
            list($rule, $paramString) = explode(':', $rule, 2);
            $params = explode(',', $paramString);
        }

        $value = $this->data[$field] ?? null;

        switch ($rule) {
            case 'required':
                if (empty($value) && $value !== '0') {
                    $this->addError($field, "$field is required");
                }
                break;

            case 'email':
                if ($value && !filter_var($value, FILTER_VALIDATE_EMAIL)) {
                    $this->addError($field, "$field must be a valid email address");
                }
                break;

            case 'min':
                $min = $params[0];
                if (strlen($value) < $min) {
                    $this->addError($field, "$field must be at least $min characters");
                }
                break;

            case 'max':
                $max = $params[0];
                if (strlen($value) > $max) {
                    $this->addError($field, "$field must not exceed $max characters");
                }
                break;

            case 'numeric':
                if ($value && !is_numeric($value)) {
                    $this->addError($field, "$field must be a number");
                }
                break;

            case 'integer':
                if ($value && !filter_var($value, FILTER_VALIDATE_INT)) {
                    $this->addError($field, "$field must be an integer");
                }
                break;

            case 'alpha':
                if ($value && !ctype_alpha(str_replace(' ', '', $value))) {
                    $this->addError($field, "$field must contain only letters");
                }
                break;

            case 'alphanumeric':
                if ($value && !ctype_alnum(str_replace(' ', '', $value))) {
                    $this->addError($field, "$field must contain only letters and numbers");
                }
                break;

            case 'date':
                if ($value && !strtotime($value)) {
                    $this->addError($field, "$field must be a valid date");
                }
                break;

            case 'in':
                if ($value && !in_array($value, $params)) {
                    $this->addError($field, "$field must be one of: " . implode(', ', $params));
                }
                break;

            case 'unique':
                list($table, $column) = $params;
                if ($this->checkUnique($table, $column, $value)) {
                    $this->addError($field, "$field already exists");
                }
                break;

            case 'match':
                $matchField = $params[0];
                if ($value !== ($this->data[$matchField] ?? null)) {
                    $this->addError($field, "$field must match $matchField");
                }
                break;

            case 'url':
                if ($value && !filter_var($value, FILTER_VALIDATE_URL)) {
                    $this->addError($field, "$field must be a valid URL");
                }
                break;

            case 'phone':
                if ($value && !preg_match('/^[+]?[0-9\s\-\(\)]+$/', $value)) {
                    $this->addError($field, "$field must be a valid phone number");
                }
                break;
        }
    }

    protected function checkUnique($table, $column, $value) {
        $db = Database::getInstance()->getConnection();
        $stmt = $db->prepare("SELECT COUNT(*) as count FROM $table WHERE $column = :value");
        $stmt->execute([':value' => $value]);
        $result = $stmt->fetch();
        return $result['count'] > 0;
    }

    protected function addError($field, $message) {
        if (!isset($this->errors[$field])) {
            $this->errors[$field] = [];
        }
        $this->errors[$field][] = $message;
    }

    public function getErrors() {
        return $this->errors;
    }

    public function getFirstError() {
        if (empty($this->errors)) {
            return null;
        }
        $firstField = array_key_first($this->errors);
        return $this->errors[$firstField][0];
    }

    public static function sanitize($value, $type = 'string') {
        switch ($type) {
            case 'string':
                return htmlspecialchars(trim($value), ENT_QUOTES, 'UTF-8');
            case 'email':
                return filter_var(trim($value), FILTER_SANITIZE_EMAIL);
            case 'int':
                return (int) $value;
            case 'float':
                return (float) $value;
            case 'url':
                return filter_var(trim($value), FILTER_SANITIZE_URL);
            default:
                return trim($value);
        }
    }
}
