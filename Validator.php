<?php

declare(strict_types=1);

namespace App\Core;

use DateTime;
use LogicException;
use PDO;

/**
 * Checks form data against rules, so every page validates the same way.
 *
 *   $validator = new Validator();
 *   $ok = $validator->validate($data, [
 *       'title'       => 'required|min:3|max:150',
 *       'type'        => 'required|in:lost,found',
 *       'item_date'   => 'required|date|before_or_today',
 *       'category_id' => 'required|integer|exists:categories,id',
 *       'email'       => 'required|email|max:150|unique:users,email',
 *       'password_confirm' => 'same:password',
 *   ]);
 *
 * Rules:
 *   required, email, integer, date (YYYY-MM-DD), before_or_today,
 *   min:N / max:N (number of characters), in:a,b,c, same:other_field,
 *   unique:table,column and exists:table,column (these two need a database connection).
 *
 * Empty optional fields are skipped: only "required" checks empty values.
 * Each field gets at most one error (the first rule that fails).
 */
final class Validator
{
    /** @var array<string, string> */
    private array $errors = [];

    public function __construct(private ?PDO $db = null)
    {
    }

    /**
     * @param array<string, mixed>  $data     the form values
     * @param array<string, string> $rules    field => "rule|rule:param"
     * @param array<string, string> $labels   field => name shown in messages, e.g. 'item_date' => 'Date'
     * @param array<string, string> $messages "field.rule" => custom message
     */
    public function validate(array $data, array $rules, array $labels = [], array $messages = []): bool
    {
        $this->errors = [];

        foreach ($rules as $field => $ruleList) {
            $value = $this->trimmed($data[$field] ?? null);

            foreach (explode('|', $ruleList) as $rule) {
                [$name, $param] = array_pad(explode(':', $rule, 2), 2, '');

                // Optional fields that are empty need no more checks
                if ($name !== 'required' && $this->isEmpty($value)) {
                    break;
                }

                if (!$this->passes($name, $param, $value, $data)) {
                    $label = $labels[$field] ?? ucfirst(str_replace('_', ' ', $field));
                    $this->errors[$field] = $messages["{$field}.{$name}"]
                        ?? $this->message($name, $param, $label, $labels);
                    break;
                }
            }
        }

        return $this->errors === [];
    }

    public function fails(): bool
    {
        return $this->errors !== [];
    }

    /** @return array<string, string> field => message */
    public function errors(): array
    {
        return $this->errors;
    }

    public function first(string $field): ?string
    {
        return $this->errors[$field] ?? null;
    }

    /** @param array<string, mixed> $data */
    private function passes(string $rule, string $param, mixed $value, array $data): bool
    {
        return match ($rule) {
            'required'        => !$this->isEmpty($value),
            'email'           => filter_var($value, FILTER_VALIDATE_EMAIL) !== false,
            'integer'         => filter_var($value, FILTER_VALIDATE_INT) !== false,
            'min'             => is_string($value) && mb_strlen($value) >= (int) $param,
            'max'             => is_string($value) && mb_strlen($value) <= (int) $param,
            'in'              => in_array((string) $value, explode(',', $param), true),
            'same'            => $value === $this->trimmed($data[$param] ?? null),
            'date'            => $this->isDate($value),
            'before_or_today' => $this->isDate($value) && $value <= date('Y-m-d'),
            'unique'          => !$this->existsInTable($param, $value),
            'exists'          => $this->existsInTable($param, $value),
            default           => throw new LogicException("Unknown validation rule: {$rule}"),
        };
    }

    /** @param array<string, string> $labels */
    private function message(string $rule, string $param, string $label, array $labels): string
    {
        return match ($rule) {
            'required'        => "{$label} is required.",
            'email'           => "{$label} must be a valid email address.",
            'integer'         => "{$label} must be a whole number.",
            'min'             => "{$label} must be at least {$param} characters.",
            'max'             => "{$label} must not be longer than {$param} characters.",
            'in'              => "Please choose a valid " . mb_strtolower($label) . '.',
            'same'            => "{$label} does not match " . mb_strtolower($labels[$param] ?? $param) . '.',
            'date'            => "{$label} must be a valid date.",
            'before_or_today' => "{$label} cannot be in the future.",
            'unique'          => "{$label} is already used.",
            'exists'          => "Please choose a valid " . mb_strtolower($label) . '.',
            default           => "{$label} is not valid.",
        };
    }

    private function trimmed(mixed $value): mixed
    {
        return is_string($value) ? trim($value) : $value;
    }

    private function isEmpty(mixed $value): bool
    {
        return $value === null || $value === '' || $value === [];
    }

    private function isDate(mixed $value): bool
    {
        if (!is_string($value)) {
            return false;
        }

        $date = DateTime::createFromFormat('Y-m-d', $value);
        return $date !== false && $date->format('Y-m-d') === $value;
    }

    /** $param is "table,column", written by the developer in the rules (never user input). */
    private function existsInTable(string $param, mixed $value): bool
    {
        if ($this->db === null) {
            throw new LogicException('The unique/exists rules need a database connection.');
        }

        [$table, $column] = array_pad(explode(',', $param, 2), 2, 'id');
        if (!preg_match('/^[a-z_]+$/', $table) || !preg_match('/^[a-z_]+$/', $column)) {
            throw new LogicException("Invalid table or column in rule: {$param}");
        }

        $stmt = $this->db->prepare("SELECT 1 FROM {$table} WHERE {$column} = ? LIMIT 1");
        $stmt->execute([$value]);

        return $stmt->fetchColumn() !== false;
    }
}
