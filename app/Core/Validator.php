<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Small rule-based validator.
 * Rules: required, nullable, string, email, numeric, integer, min:n, max:n, between:a,b, in:a,b,c,
 *        date, datetime, mobile, regex:/x/, confirmed, password, unique:table,column[,ignoreId]
 */
final class Validator
{
    private array $errors = [];

    public function __construct(private array $data, private array $rules, private array $labels = [])
    {
    }

    public static function make(array $data, array $rules, array $labels = []): self
    {
        $v = new self($data, $rules, $labels);
        $v->run();
        return $v;
    }

    /** Validate and return the cleaned subset, or throw ValidationException. */
    public static function validate(array $data, array $rules, array $labels = []): array
    {
        $v = self::make($data, $rules, $labels);
        if ($v->fails()) {
            throw new ValidationException($v->firstError(), $v->errors());
        }
        return $v->validated();
    }

    public function run(): void
    {
        foreach ($this->rules as $field => $ruleString) {
            $rules = is_array($ruleString) ? $ruleString : explode('|', $ruleString);
            $value = $this->data[$field] ?? null;
            if (is_string($value)) {
                $value = trim($value);
                $this->data[$field] = $value;
            }
            $empty = $value === null || $value === '' || $value === [];
            if ($empty) {
                if (in_array('required', $rules, true)) {
                    $this->addError($field, '%s is required.');
                }
                $this->data[$field] = null;
                continue;
            }
            foreach ($rules as $rule) {
                [$name, $arg] = array_pad(explode(':', $rule, 2), 2, null);
                if (!$this->check($field, $name, $arg, $value)) {
                    break;
                }
            }
        }
    }

    private function check(string $field, string $rule, ?string $arg, mixed $value): bool
    {
        $str = is_scalar($value) ? (string) $value : '';
        $ok = match ($rule) {
            'required', 'nullable', 'string', 'array' => true,
            'email'    => filter_var($str, FILTER_VALIDATE_EMAIL) !== false && mb_strlen($str) <= 190,
            'numeric'  => is_numeric($str),
            'integer'  => filter_var($str, FILTER_VALIDATE_INT) !== false,
            'min'      => is_numeric($str) && $this->isNumericRule($field) ? (float) $str >= (float) $arg : mb_strlen($str) >= (int) $arg,
            'max'      => is_numeric($str) && $this->isNumericRule($field) ? (float) $str <= (float) $arg : mb_strlen($str) <= (int) $arg,
            'between'  => (function () use ($str, $arg) { [$a, $b] = explode(',', (string) $arg); return is_numeric($str) && (float) $str >= (float) $a && (float) $str <= (float) $b; })(),
            'in'       => in_array($str, explode(',', (string) $arg), true),
            'date'     => self::parseDate($str, 'Y-m-d') !== null,
            'datetime' => self::parseDate($str, 'Y-m-d\TH:i') !== null || self::parseDate($str, 'Y-m-d H:i:s') !== null || self::parseDate($str, 'Y-m-d H:i') !== null,
            'mobile'   => (bool) preg_match('/^\+?[0-9]{10,15}$/', preg_replace('/[\s\-]/', '', $str)),
            'regex'    => (bool) preg_match((string) $arg, $str),
            'confirmed'=> isset($this->data[$field . '_confirmation']) && $this->data[$field . '_confirmation'] === $value,
            'password' => mb_strlen($str) >= (int) ($arg ?: 8) && preg_match('/[A-Za-z]/', $str) && preg_match('/[0-9]/', $str),
            'unique'   => $this->unique($arg, $str),
            default    => throw new \InvalidArgumentException("Unknown rule {$rule}"),
        };
        if (!$ok) {
            $msg = match ($rule) {
                'email'     => '%s must be a valid email address.',
                'numeric'   => '%s must be a number.',
                'integer'   => '%s must be a whole number.',
                'min'       => $this->isNumericRule($field) ? "%s must be at least {$arg}." : "%s must be at least {$arg} characters.",
                'max'       => $this->isNumericRule($field) ? "%s may not be greater than {$arg}." : "%s may not be longer than {$arg} characters.",
                'between'   => "%s must be between " . str_replace(',', ' and ', (string) $arg) . '.',
                'in'        => '%s has an invalid value.',
                'date', 'datetime' => '%s must be a valid date.',
                'mobile'    => '%s must be a valid 10-15 digit mobile number.',
                'confirmed' => '%s confirmation does not match.',
                'password'  => '%s must be at least ' . ($arg ?: 8) . ' characters and contain letters and numbers.',
                'unique'    => '%s is already in use.',
                default     => '%s is invalid.',
            };
            $this->addError($field, $msg);
        }
        return $ok;
    }

    private function isNumericRule(string $field): bool
    {
        $rules = is_array($this->rules[$field]) ? $this->rules[$field] : explode('|', $this->rules[$field]);
        return in_array('numeric', $rules, true) || in_array('integer', $rules, true);
    }

    private function unique(?string $arg, string $value): bool
    {
        $parts = explode(',', (string) $arg);
        [$table, $column] = [$parts[0], $parts[1] ?? 'id'];
        Database::assertIdentifier($table);
        Database::assertIdentifier($column);
        $sql = "SELECT COUNT(*) FROM `{$table}` WHERE `{$column}` = ?";
        $params = [$value];
        if (!empty($parts[2])) {
            $sql .= ' AND id <> ?';
            $params[] = (int) $parts[2];
        }
        return (int) Database::instance()->value($sql, $params) === 0;
    }

    public static function parseDate(string $value, string $format): ?\DateTimeImmutable
    {
        $d = \DateTimeImmutable::createFromFormat('!' . $format, $value);
        return $d && $d->format($format) === $value ? $d : null;
    }

    private function addError(string $field, string $template): void
    {
        $label = $this->labels[$field] ?? ucfirst(str_replace('_', ' ', $field));
        $this->errors[$field][] = sprintf($template, $label);
    }

    public function fails(): bool
    {
        return $this->errors !== [];
    }

    public function errors(): array
    {
        return $this->errors;
    }

    public function firstError(): string
    {
        foreach ($this->errors as $messages) {
            return $messages[0];
        }
        return '';
    }

    public function validated(): array
    {
        return array_intersect_key($this->data, $this->rules);
    }
}
