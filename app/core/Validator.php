<?php
declare(strict_types=1);

/**
 * Validator
 * Reusable server-side input validator collecting field-level error messages.
 */
class Validator
{
    private array $data;
    private array $errors = [];

    public function __construct(array $data)
    {
        $this->data = $data;
    }

    public function value(string $field): string
    {
        return trim((string) ($this->data[$field] ?? ''));
    }

    public function required(string $field, string $label): self
    {
        if ($this->value($field) === '') {
            $this->addError($field, "{$label} is required.");
        }
        return $this;
    }

    public function email(string $field, string $label = 'Email'): self
    {
        $val = $this->value($field);
        if ($val !== '' && !filter_var($val, FILTER_VALIDATE_EMAIL)) {
            $this->addError($field, "{$label} must be a valid email address.");
        }
        return $this;
    }

    public function minLength(string $field, int $min, string $label): self
    {
        $val = $this->value($field);
        if ($val !== '' && mb_strlen($val) < $min) {
            $this->addError($field, "{$label} must be at least {$min} characters.");
        }
        return $this;
    }

    public function maxLength(string $field, int $max, string $label): self
    {
        $val = $this->value($field);
        if ($val !== '' && mb_strlen($val) > $max) {
            $this->addError($field, "{$label} must not exceed {$max} characters.");
        }
        return $this;
    }

    public function inList(string $field, array $allowed, string $label): self
    {
        $val = $this->value($field);
        if ($val !== '' && !in_array($val, $allowed, true)) {
            $this->addError($field, "Please select a valid {$label}.");
        }
        return $this;
    }

    public function positiveInt(string $field, string $label): self
    {
        $val = $this->value($field);
        if ($val !== '' && (!ctype_digit($val) || (int) $val <= 0)) {
            $this->addError($field, "{$label} must be a valid positive number.");
        }
        return $this;
    }

    public function nonNegativeNumber(string $field, string $label): self
    {
        $val = $this->value($field);
        if ($val !== '' && (!is_numeric($val) || (float) $val < 0)) {
            $this->addError($field, "{$label} must be zero or greater.");
        }
        return $this;
    }

    public function intRange(string $field, int $min, int $max, string $label): self
    {
        $val = $this->value($field);
        if ($val !== '' && (filter_var($val, FILTER_VALIDATE_INT) === false || (int) $val < $min || (int) $val > $max)) {
            $this->addError($field, "{$label} must be between {$min} and {$max}.");
        }
        return $this;
    }

    public function date(string $field, string $label = 'Date'): self
    {
        $val = $this->value($field);
        if ($val !== '') {
            $dt = DateTimeImmutable::createFromFormat('Y-m-d', $val);
            if (!$dt || $dt->format('Y-m-d') !== $val) {
                $this->addError($field, "{$label} must be a valid date (YYYY-MM-DD).");
            }
        }
        return $this;
    }

    public function futureOrToday(string $field, string $label = 'Date'): self
    {
        $val = $this->value($field);
        if ($val !== '' && !$this->firstError($field)) {
            $today = date('Y-m-d');
            if ($val < $today) {
                $this->addError($field, "{$label} cannot be in the past.");
            }
        }
        return $this;
    }

    public function matches(string $field, string $otherField, string $message): self
    {
        if ($this->value($field) !== $this->value($otherField)) {
            $this->addError($field, $message);
        }
        return $this;
    }

    public function phone(string $field, string $label = 'Phone'): self
    {
        $val = $this->value($field);
        if ($val !== '' && !preg_match('/^[0-9+\s\-().]{7,25}$/', $val)) {
            $this->addError($field, "{$label} format is invalid.");
        }
        return $this;
    }

    public function addError(string $field, string $message): void
    {
        if (!isset($this->errors[$field])) {
            $this->errors[$field] = $message;
        }
    }

    public function passes(): bool
    {
        return empty($this->errors);
    }

    public function errors(): array
    {
        return $this->errors;
    }

    public function firstError(string $field): ?string
    {
        return $this->errors[$field] ?? null;
    }
}
