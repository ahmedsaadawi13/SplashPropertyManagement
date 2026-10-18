<?php
// FILE: /app/helpers/ValidationHelper.php
//
// Rules are pipe-separated: 'required|email|max:190'. Field names may use dot
// notation for nested arrays ('tenant.email'). Rules other than "required"
// are skipped when the value is empty, so optional fields need no special flag.

class ValidationHelper
{
    protected $errors = array();
    protected $data = array();

    public function validate($data, $rules)
    {
        $this->data = is_array($data) ? $data : array();
        $this->errors = array();

        foreach ($rules as $field => $ruleSet) {
            $value = $this->value($field);
            foreach (explode('|', $ruleSet) as $rule) {
                $param = null;
                if (strpos($rule, ':') !== false) {
                    list($rule, $param) = explode(':', $rule, 2);
                }
                if ($rule !== 'required' && $this->isEmpty($value)) {
                    continue;
                }
                $message = $this->check($rule, $param, $value, $field);
                if ($message !== null) {
                    $this->errors[$field][] = $message;
                    break;
                }
            }
        }
        return empty($this->errors);
    }

    protected function check($rule, $param, $value, $field)
    {
        $label = ucfirst(str_replace(array('_', '.'), ' ', $field));
        if (is_array($value) && $rule !== 'required') {
            return "$label is invalid.";
        }

        switch ($rule) {
            case 'required':
                return $this->isEmpty($value) ? "$label is required." : null;
            case 'email':
                return filter_var($value, FILTER_VALIDATE_EMAIL) === false ? "$label must be a valid email address." : null;
            case 'phone':
                return preg_match('/^\+?[0-9 ().-]{5,30}$/', $value) ? null : "$label must be a valid phone number.";
            case 'min':
                return mb_strlen($value) < (int) $param ? "$label must be at least $param characters." : null;
            case 'max':
                return mb_strlen($value) > (int) $param ? "$label must not exceed $param characters." : null;
            case 'numeric':
                return is_numeric($value) ? null : "$label must be a number.";
            case 'integer':
                return filter_var($value, FILTER_VALIDATE_INT) === false ? "$label must be a whole number." : null;
            case 'gte':
                return is_numeric($value) && $value >= (float) $param ? null : "$label must be at least $param.";
            case 'gt':
                return is_numeric($value) && $value > (float) $param ? null : "$label must be greater than $param.";
            case 'lte':
                return is_numeric($value) && $value <= (float) $param ? null : "$label must be at most $param.";
            case 'date':
                return $this->isDate($value) ? null : "$label must be a valid date (YYYY-MM-DD).";
            case 'after_or_equal':
                $other = $this->value($param);
                return $this->isDate($value) && $this->isDate($other) && $value >= $other ? null : "$label must be on or after " . str_replace('_', ' ', $param) . '.';
            case 'in':
                return in_array((string) $value, explode(',', $param), true) ? null : "$label has an invalid value.";
            case 'match':
                return $value === $this->value($param) ? null : "$label does not match.";
            case 'currency':
                return preg_match('/^[A-Z]{3}$/', $value) ? null : "$label must be a 3-letter currency code.";
            case 'timezone':
                return in_array($value, timezone_identifiers_list(), true) ? null : "$label must be a valid timezone.";
            case 'password':
                return mb_strlen($value) >= 8 && preg_match('/[A-Za-z]/', $value) && preg_match('/[0-9]/', $value)
                    ? null : "$label must be at least 8 characters and include letters and numbers.";
        }
        throw new InvalidArgumentException("Unknown validation rule: $rule");
    }

    protected function value($field)
    {
        $current = $this->data;
        foreach (explode('.', $field) as $part) {
            if (!is_array($current) || !array_key_exists($part, $current)) {
                return null;
            }
            $current = $current[$part];
        }
        return is_string($current) ? trim($current) : $current;
    }

    protected function isEmpty($value)
    {
        return $value === null || $value === '' || (is_array($value) && !$value);
    }

    protected function isDate($value)
    {
        if (!is_string($value)) {
            return false;
        }
        $d = DateTime::createFromFormat('!Y-m-d', $value);
        return $d !== false && $d->format('Y-m-d') === $value;
    }

    public function getErrors()
    {
        return $this->errors;
    }

    public function getFirstError()
    {
        foreach ($this->errors as $messages) {
            return $messages[0];
        }
        return null;
    }

    public function allMessages()
    {
        $all = array();
        foreach ($this->errors as $messages) {
            foreach ($messages as $m) {
                $all[] = $m;
            }
        }
        return $all;
    }
}
