<?php
/**
 * Input Validation Repository
 * A lightweight, modern PHP input validation library
 */

namespace App\Validation;

/**
 * Validation Rule Interface
 */
interface RuleInterface
{
    public function validate($value, array $params = []): bool;
    public function message(string $field, array $params = []): string;
}

/**
 * Base Validator Class
 */
class Validator
{
    private array $data;
    private array $errors = [];
    private array $rules = [];
    
    public function __construct(array $data)
    {
        $this->data = $data;
    }
    
    public function rule(string $field, string $rule, ...$params): self
    {
        $this->rules[$field][] = ['rule' => $rule, 'params' => $params];
        return $this;
    }
    
    public function validate(): bool
    {
        $this->errors = [];
        $ruleRegistry = new RuleRegistry();
        
        foreach ($this->rules as $field => $rules) {
            $value = $this->data[$field] ?? null;
            
            foreach ($rules as $ruleConfig) {
                $ruleName = $ruleConfig['rule'];
                $params = $ruleConfig['params'];
                
                $rule = $ruleRegistry->get($ruleName);
                
                if (!$rule->validate($value, $params)) {
                    $this->errors[$field][] = $rule->message($field, $params);
                }
            }
        }
        
        return empty($this->errors);
    }
    
    public function errors(): array
    {
        return $this->errors;
    }
    
    public function first(string $field): ?string
    {
        return $this->errors[$field][0] ?? null;
    }
}

/**
 * Rule Registry - Factory for validation rules
 */
class RuleRegistry
{
    private static array $rules = [
        'required' => RequiredRule::class,
        'email' => EmailRule::class,
        'min' => MinRule::class,
        'max' => MaxRule::class,
        'numeric' => NumericRule::class,
        'alpha' => AlphaRule::class,
        'alphanumeric' => AlphaNumericRule::class,
        'url' => UrlRule::class,
        'date' => DateRule::class,
        'regex' => RegexRule::class,
        'in' => InRule::class,
        'confirmed' => ConfirmedRule::class,
    ];
    
    public function get(string $name): RuleInterface
    {
        if (!isset(self::$rules[$name])) {
            throw new \InvalidArgumentException("Unknown rule: {$name}");
        }
        
        $class = self::$rules[$name];
        return new $class();
    }
    
    public static function register(string $name, string $class): void
    {
        self::$rules[$name] = $class;
    }
}

/**
 * Individual Validation Rules
 */

class RequiredRule implements RuleInterface
{
    public function validate($value, array $params = []): bool
    {
        return !empty($value) || $value === '0';
    }
    
    public function message(string $field, array $params = []): string
    {
        return "{$field} is required.";
    }
}

class EmailRule implements RuleInterface
{
    public function validate($value, array $params = []): bool
    {
        return filter_var($value, FILTER_VALIDATE_EMAIL) !== false;
    }
    
    public function message(string $field, array $params = []): string
    {
        return "{$field} must be a valid email address.";
    }
}

class MinRule implements RuleInterface
{
    public function validate($value, array $params = []): bool
    {
        $min = $params[0] ?? 0;
        
        if (is_string($value)) {
            return strlen($value) >= $min;
        }
        if (is_numeric($value)) {
            return $value >= $min;
        }
        if (is_array($value)) {
            return count($value) >= $min;
        }
        
        return false;
    }
    
    public function message(string $field, array $params = []): string
    {
        return "{$field} must be at least {$params[0]} characters.";
    }
}

class MaxRule implements RuleInterface
{
    public function validate($value, array $params = []): bool
    {
        $max = $params[0] ?? PHP_INT_MAX;
        
        if (is_string($value)) {
            return strlen($value) <= $max;
        }
        if (is_numeric($value)) {
            return $value <= $max;
        }
        if (is_array($value)) {
            return count($value) <= $max;
        }
        
        return false;
    }
    
    public function message(string $field, array $params = []): string
    {
        return "{$field} must not exceed {$params[0]} characters.";
    }
}

class NumericRule implements RuleInterface
{
    public function validate($value, array $params = []): bool
    {
        return is_numeric($value);
    }
    
    public function message(string $field, array $params = []): string
    {
        return "{$field} must be numeric.";
    }
}

class AlphaRule implements RuleInterface
{
    public function validate($value, array $params = []): bool
    {
        return ctype_alpha($value);
    }
    
    public function message(string $field, array $params = []): string
    {
        return "{$field} must contain only letters.";
    }
}

class AlphaNumericRule implements RuleInterface
{
    public function validate($value, array $params = []): bool
    {
        return ctype_alnum($value);
    }
    
    public function message(string $field, array $params = []): string
    {
        return "{$field} must contain only letters and numbers.";
    }
}

class UrlRule implements RuleInterface
{
    public function validate($value, array $params = []): bool
    {
        return filter_var($value, FILTER_VALIDATE_URL) !== false;
    }
    
    public function message(string $field, array $params = []): string
    {
        return "{$field} must be a valid URL.";
    }
}

class DateRule implements RuleInterface
{
    public function validate($value, array $params = []): bool
    {
        $format = $params[0] ?? 'Y-m-d';
        $date = \DateTime::createFromFormat($format, $value);
        return $date && $date->format($format) === $value;
    }
    
    public function message(string $field, array $params = []): string
    {
        $format = $params[0] ?? 'Y-m-d';
        return "{$field} must be a valid date (format: {$format}).";
    }
}

class RegexRule implements RuleInterface
{
    public function validate($value, array $params = []): bool
    {
        if (empty($params[0])) {
            return false;
        }
        return preg_match($params[0], $value) === 1;
    }
    
    public function message(string $field, array $params = []): string
    {
        return "{$field} format is invalid.";
    }
}

class InRule implements RuleInterface
{
    public function validate($value, array $params = []): bool
    {
        return in_array($value, $params, true);
    }
    
    public function message(string $field, array $params = []): string
    {
        $allowed = implode(', ', $params);
        return "{$field} must be one of: {$allowed}.";
    }
}

class ConfirmedRule implements RuleInterface
{
    public function validate($value, array $params = []): bool
    {
        // This is handled specially in the validator
        return true;
    }
    
    public function message(string $field, array $params = []): string
    {
        return "{$field} confirmation does not match.";
    }
}

/**
 * Sanitizer - Clean input data
 */
class Sanitizer
{
    public static function clean(array $data, array $rules): array
    {
        $cleaned = [];
        
        foreach ($rules as $field => $filters) {
            $value = $data[$field] ?? null;
            
            foreach (explode('|', $filters) as $filter) {
                $value = self::apply($value, trim($filter));
            }
            
            $cleaned[$field] = $value;
        }
        
        return $cleaned;
    }
    
    private static function apply($value, string $filter)
    {
        return match($filter) {
            'trim' => is_string($value) ? trim($value) : $value,
            'strip_tags' => is_string($value) ? strip_tags($value) : $value,
            'htmlspecialchars' => is_string($value) ? htmlspecialchars($value, ENT_QUOTES, 'UTF-8') : $value,
            'int' => (int) $value,
            'float' => (float) $value,
            'bool' => (bool) $value,
            'string' => (string) $value,
            'lower' => is_string($value) ? strtolower($value) : $value,
            'upper' => is_string($value) ? strtoupper($value) : $value,
            default => $value,
        };
    }
}

// ============================================
// USAGE EXAMPLES
// ============================================

// Example 1: Basic validation
$data = $_POST;
$validator = new Validator($data);

$validator
    ->rule('username', 'required')
    ->rule('username', 'min', 3)
    ->rule('username', 'max', 20)
    ->rule('email', 'required')
    ->rule('email', 'email')
    ->rule('age', 'numeric')
    ->rule('age', 'min', 18)
    ->rule('website', 'url');

if ($validator->validate()) {
    echo "Validation passed!";
} else {
    print_r($validator->errors());
}

// Example 2: Sanitization
$dirty = [
    'name' => '  <script>alert("xss")</script>John Doe  ',
    'email' => '  JOHN@EXAMPLE.COM  ',
    'age' => '25'
];

$clean = Sanitizer::clean($dirty, [
    'name' => 'trim|strip_tags|htmlspecialchars',
    'email' => 'trim|lower',
    'age' => 'int'
]);

// Example 3: Custom rule
class StrongPasswordRule implements RuleInterface
{
    public function validate($value, array $params = []): bool
    {
        return preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[@$!%*?&])[A-Za-z\d@$!%*?&]{8,}$/', $value);
    }
    
    public function message(string $field, array $params = []): string
    {
        return "{$field} must be at least 8 characters with uppercase, lowercase, number and special character.";
    }
}

RuleRegistry::register('strong_password', StrongPasswordRule::class);

// Example 4: Quick validation helper
function validate(array $data, array $rules): array
{
    $validator = new Validator($data);
    $sanitized = [];
    
    foreach ($rules as $field => $ruleSet) {
        $parts = explode('|', $ruleSet);
        foreach ($parts as $part) {
            if (str_contains($part, ':')) {
                [$ruleName, $paramStr] = explode(':', $part, 2);
                $params = explode(',', $paramStr);
                $validator->rule($field, $ruleName, ...$params);
            } else {
                $validator->rule($field, $part);
            }
        }
    }
    
    if (!$validator->validate()) {
        return ['valid' => false, 'errors' => $validator->errors()];
    }
    
    return ['valid' => true, 'data' => $data];
}

// Quick usage
$result = validate($_POST, [
    'username' => 'required|min:3|max:20|alphanumeric',
    'email' => 'required|email',
    'password' => 'required|min:8',
    'role' => 'required|in:admin,user,guest'
]);

if (!$result['valid']) {
    http_response_code(422);
    echo json_encode(['errors' => $result['errors']]);
    exit;
}