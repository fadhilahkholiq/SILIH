<?php

namespace App\Services;

use App\Enums\CustomFieldType;
use Illuminate\Validation\ValidationException;

class CustomFieldValidator
{
    /**
     * Validate and normalize custom_attributes against a category's custom_field_schema.
     *
     * @param  array<int, array{key: string, label: string, type: string, required?: bool, options?: array<int, string>}>|null  $schema
     * @param  array<string, mixed>|null  $attributes
     * @return array<string, mixed>|null
     *
     * @throws ValidationException
     */
    public function validate(?array $schema, ?array $attributes, bool $requireMandatory = true): ?array
    {
        if (empty($schema)) {
            return $attributes ?: null;
        }

        $input = $attributes ?? [];
        $errors = [];
        $normalized = [];

        foreach ($schema as $field) {
            $key = $field['key'];
            $label = $field['label'] ?? $key;
            $type = $field['type'] ?? CustomFieldType::Text->value;
            $required = (bool) ($field['required'] ?? false);
            $options = $field['options'] ?? [];

            $hasKey = array_key_exists($key, $input);
            $rawValue = $hasKey ? $input[$key] : null;
            $isEmpty = $rawValue === null || $rawValue === '';

            if ($isEmpty) {
                if ($requireMandatory && $required) {
                    $errors["custom_attributes.{$key}"] = [
                        __('catalog.custom_field_required', ['field' => $label]),
                    ];
                }

                continue;
            }

            switch ($type) {
                case CustomFieldType::Number->value:
                    if (! is_numeric($rawValue)) {
                        $errors["custom_attributes.{$key}"] = [
                            __('catalog.custom_field_number', ['field' => $label]),
                        ];
                    } else {
                        $normalized[$key] = str_contains((string) $rawValue, '.')
                            ? (float) $rawValue
                            : (int) $rawValue;
                    }
                    break;

                case CustomFieldType::Date->value:
                    if (! is_string($rawValue) || ! $this->isValidDate($rawValue)) {
                        $errors["custom_attributes.{$key}"] = [
                            __('catalog.custom_field_date', ['field' => $label]),
                        ];
                    } else {
                        $normalized[$key] = $rawValue;
                    }
                    break;

                case CustomFieldType::Boolean->value:
                    $parsed = filter_var($rawValue, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
                    if ($parsed === null && ! is_bool($rawValue)) {
                        $errors["custom_attributes.{$key}"] = [
                            __('catalog.custom_field_boolean', ['field' => $label]),
                        ];
                    } else {
                        $normalized[$key] = (bool) ($parsed ?? $rawValue);
                    }
                    break;

                case CustomFieldType::Select->value:
                    if (! is_string($rawValue) || ! in_array($rawValue, $options, true)) {
                        $errors["custom_attributes.{$key}"] = [
                            __('catalog.custom_field_select', ['field' => $label]),
                        ];
                    } else {
                        $normalized[$key] = $rawValue;
                    }
                    break;

                case CustomFieldType::Text->value:
                default:
                    if (! is_scalar($rawValue)) {
                        $errors["custom_attributes.{$key}"] = [
                            __('catalog.custom_field_text', ['field' => $label]),
                        ];
                    } else {
                        $normalized[$key] = trim((string) $rawValue);
                    }
                    break;
            }
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        return $normalized === [] ? null : $normalized;
    }

    private function isValidDate(string $value): bool
    {
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) !== 1) {
            return false;
        }

        [$year, $month, $day] = array_map('intval', explode('-', $value));

        return checkdate($month, $day, $year);
    }
}
