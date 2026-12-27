<?php
declare(strict_types=1);

namespace App\Core;

final class Validator
{
    /** @var array<string, string> */
    private array $errors = [];

    public function required(string $field, ?string $value, string $label): self
    {
        if (trim((string)$value) === '') {
            $this->errors[$field] = "{$label} is required.";
        }
        return $this;
    }

    public function email(string $field, ?string $value, bool $required = true): self
    {
        $clean = trim((string)$value);
        if ($clean === '') {
            if ($required) {
                $this->errors[$field] = 'A valid email address is required.';
            }
            return $this;
        }
        if (strlen($clean) > 254 || filter_var($clean, FILTER_VALIDATE_EMAIL) === false) {
            $this->errors[$field] = 'Please enter a valid email address.';
        }
        return $this;
    }

    public function length(string $field, ?string $value, int $min, int $max, string $label): self
    {
        if (isset($this->errors[$field])) {
            return $this;
        }
        $clean = trim((string)$value);
        if ($clean === '' && $min === 0) {
            return $this;
        }
        $len = function_exists('mb_strlen') ? mb_strlen($clean, 'UTF-8') : strlen($clean);
        if ($len < $min) {
            $this->errors[$field] = "{$label} must be at least {$min} characters.";
        } elseif ($len > $max) {
            $this->errors[$field] = "{$label} must not exceed {$max} characters.";
        }
        return $this;
    }

    public function inList(string $field, ?string $value, array $allowed, string $label): self
    {
        $clean = trim((string)$value);
        if ($clean !== '' && !in_array($clean, $allowed, true)) {
            $this->errors[$field] = "Please select a valid {$label}.";
        }
        return $this;
    }

    public function phone(string $field, ?string $value): self
    {
        $clean = trim((string)$value);
        if ($clean !== '' && !preg_match('/^[0-9+\-\s().]{7,25}$/', $clean)) {
            $this->errors[$field] = 'Please enter a valid telephone number.';
        }
        return $this;
    }

    public function accepted(string $field, mixed $value, string $message = 'Please confirm consent before submitting.'): self
    {
        $ok = $value === true || $value === '1' || $value === 'on' || $value === 'true';
        if (!$ok) {
            $this->errors[$field] = $message;
        }
        return $this;
    }

    public function fails(): bool
    {
        return !empty($this->errors);
    }

    /** @return array<string, string> */
    public function errors(): array
    {
        return $this->errors;
    }
}
