<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Server-side form checks. Each rule adds at most one error per field.
 * Usage: $v = new Validator(Request::all()); $v->required('email', 'Email')->email('email');
 */
final class Validator
{
    private array $errors = [];

    public function __construct(private readonly array $data)
    {
    }

    /** The trimmed text value of a field ('' if missing or not text). */
    public function value(string $field): string
    {
        $value = $this->data[$field] ?? '';
        return is_string($value) ? trim($value) : '';
    }

    public function required(string $field, string $label): self
    {
        if ($this->value($field) === '') {
            $this->add($field, $label . ' is required.');
        }
        return $this;
    }

    public function maxLength(string $field, int $max, string $label): self
    {
        if (mb_strlen($this->value($field)) > $max) {
            $this->add($field, $label . ' must be at most ' . $max . ' characters.');
        }
        return $this;
    }

    public function email(string $field): self
    {
        $value = $this->value($field);
        if ($value !== '' && (filter_var($value, FILTER_VALIDATE_EMAIL) === false || strlen($value) > 255)) {
            $this->add($field, 'Enter a valid email address.');
        }
        return $this;
    }

    /** Philippine mobile number: 09XXXXXXXXX or +639XXXXXXXXX (empty is allowed; add required() if needed). */
    public function phone(string $field): self
    {
        $value = $this->value($field);
        if ($value !== '' && self::normalizePhone($value) === null) {
            $this->add($field, 'Enter a mobile number like 09171234567.');
        }
        return $this;
    }

    public function in(string $field, array $allowed, string $label): self
    {
        if (!in_array($this->value($field), $allowed, true)) {
            $this->add($field, 'Choose a valid ' . strtolower($label) . '.');
        }
        return $this;
    }

    public function intRange(string $field, int $min, int $max, string $label): self
    {
        $value = $this->value($field);
        if (!preg_match('/^-?\d{1,9}$/', $value) || (int) $value < $min || (int) $value > $max) {
            $this->add($field, $label . ' must be a whole number from ' . $min . ' to ' . $max . '.');
        }
        return $this;
    }

    /** Peso amount with up to 2 decimals, more than 0 and below 1,000,000. */
    public function money(string $field, string $label): self
    {
        $value = $this->value($field);
        if (!preg_match('/^\d{1,6}(\.\d{1,2})?$/', $value) || Money::toCents($value) === 0) {
            $this->add($field, $label . ' must be an amount like 2.50.');
        }
        return $this;
    }

    /** Percentage from 0 to 100 with up to 2 decimals. */
    public function percent(string $field, string $label): self
    {
        $value = $this->value($field);
        if (!preg_match('/^\d{1,3}(\.\d{1,2})?$/', $value) || (float) $value > 100) {
            $this->add($field, $label . ' must be a percentage from 0 to 100.');
        }
        return $this;
    }

    /** Time of day as HH:MM (24-hour). */
    public function time(string $field, string $label): self
    {
        if (!preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $this->value($field))) {
            $this->add($field, $label . ' must be a time like 08:30.');
        }
        return $this;
    }

    /** At least 8 characters with a letter and a number, typed the same twice. */
    public function password(string $field, string $confirmField): self
    {
        $password = $this->data[$field] ?? '';
        $password = is_string($password) ? $password : '';
        if (strlen($password) < 8 || strlen($password) > 72 || !preg_match('/[A-Za-z]/', $password) || !preg_match('/\d/', $password)) {
            $this->add($field, 'Use 8 to 72 characters with at least one letter and one number.');
        } elseif ($password !== ($this->data[$confirmField] ?? null)) {
            $this->add($confirmField, 'The two passwords do not match.');
        }
        return $this;
    }

    public function url(string $field, string $label): self
    {
        $value = $this->value($field);
        if ($value !== '' && (!str_starts_with($value, 'https://') || filter_var($value, FILTER_VALIDATE_URL) === false)) {
            $this->add($field, $label . ' must be a link that starts with https://');
        }
        return $this;
    }

    public function add(string $field, string $message): self
    {
        $this->errors[$field] ??= $message;
        return $this;
    }

    public function fails(): bool
    {
        return $this->errors !== [];
    }

    public function errors(): array
    {
        return $this->errors;
    }

    /** 09171234567 or +639171234567 -> +639171234567; anything else -> null. */
    public static function normalizePhone(string $phone): ?string
    {
        $phone = str_replace([' ', '-'], '', $phone);
        if (preg_match('/^09\d{9}$/', $phone)) {
            return '+63' . substr($phone, 1);
        }
        return preg_match('/^\+639\d{9}$/', $phone) ? $phone : null;
    }
}
