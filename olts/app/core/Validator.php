<?php
declare(strict_types=1);

// Server-side validation. Collects one error message per field.
final class Validator
{
    private array $data;
    private array $errors = [];

    public function __construct(array $data)
    {
        $this->data = $data;
    }

    // Trimmed text value of a field ('' if missing or not plain text).
    public function value(string $field): string
    {
        $v = $this->data[$field] ?? '';
        return is_scalar($v) ? trim((string) $v) : '';
    }

    public function required(string $field, string $label): self
    {
        if ($this->value($field) === '') {
            $this->addError($field, $label . ' is required.');
        }
        return $this;
    }

    public function length(string $field, string $label, int $min, int $max): self
    {
        $value = $this->value($field);
        $len   = mb_strlen($value);
        if ($value !== '' && ($len < $min || $len > $max)) {
            $this->addError($field, $label . ' must be between ' . $min . ' and ' . $max . ' characters.');
        }
        return $this;
    }

    public function email(string $field, string $label = 'Email'): self
    {
        $value = $this->value($field);
        if ($value !== '' && !filter_var($value, FILTER_VALIDATE_EMAIL)) {
            $this->addError($field, $label . ' must be a valid email address.');
        }
        return $this;
    }

    // Check a value against a regular expression.
    public function pattern(string $field, string $regex, string $message): self
    {
        $value = $this->value($field);
        if ($value !== '' && !preg_match($regex, $value)) {
            $this->addError($field, $message);
        }
        return $this;
    }

    // Value must be one of the allowed values (used for roles and statuses).
    public function inList(string $field, string $label, array $allowed): self
    {
        if (!in_array($this->value($field), $allowed, true)) {
            $this->addError($field, $label . ' is not valid.');
        }
        return $this;
    }

    // Strong password: 8 to 72 characters with at least one letter, one number and one symbol.
    // Passwords are NOT trimmed (spaces may be part of them). bcrypt reads at most 72 bytes.
    public function password(string $field, string $label = 'Password'): self
    {
        $raw = $this->data[$field] ?? '';
        $raw = is_string($raw) ? $raw : '';

        if ($raw === '') {
            $this->addError($field, $label . ' is required.');
        } elseif (strlen($raw) < 8 || strlen($raw) > 72) {
            $this->addError($field, $label . ' must be between 8 and 72 characters.');
        } elseif (!preg_match('/[A-Za-z]/', $raw)
               || !preg_match('/[0-9]/', $raw)
               || !preg_match('/[^A-Za-z0-9\s]/', $raw)) {
            $this->addError($field, $label . ' must include at least one letter, one number and one symbol (for example ! @ # $ %).');
        }
        return $this;
    }

    public function matches(string $field, string $otherField, string $message): self
    {
        if (($this->data[$field] ?? null) !== ($this->data[$otherField] ?? null)) {
            $this->addError($field, $message);
        }
        return $this;
    }

    // Only the first error of each field is kept.
    public function addError(string $field, string $message): void
    {
        if (!isset($this->errors[$field])) {
            $this->errors[$field] = $message;
        }
    }

    public function fails(): bool
    {
        return $this->errors !== [];
    }

    public function errors(): array
    {
        return $this->errors;
    }

    // Validate an ID from a URL or form: positive whole number or null.
    public static function positiveInt(mixed $value): ?int
    {
        $result = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        return $result === false ? null : $result;
    }
}