<?php

declare(strict_types=1);

namespace App\Services;

final class FormValidator
{
    /**
     * @param list<array{name: string, label: string, type: string, required?: bool, options?: list<string>}> $fields
     * @param array<string, mixed> $input
     * @return array{ok: bool, data: array<string, mixed>, errors: array<string, string>}
     */
    public function validate(array $fields, array $input): array
    {
        $data = [];
        $errors = [];

        foreach ($fields as $field) {
            $name = $field['name'];
            $label = $field['label'] ?? $name;
            $type = $field['type'] ?? 'text';
            $required = !empty($field['required']);
            $raw = $input[$name] ?? null;

            if (is_array($raw)) {
                $value = array_map(static fn ($v) => is_string($v) ? trim($v) : $v, $raw);
            } else {
                $value = is_string($raw) ? trim($raw) : $raw;
            }

            $empty = $value === null || $value === '' || $value === [];

            if ($required && $empty) {
                $errors[$name] = $label . ' is required.';
                continue;
            }

            if ($empty) {
                $data[$name] = $type === 'checkbox' ? [] : '';
                continue;
            }

            switch ($type) {
                case 'email':
                    if (!is_string($value) || !filter_var($value, FILTER_VALIDATE_EMAIL)) {
                        $errors[$name] = $label . ' must be a valid email.';
                    } else {
                        $data[$name] = $value;
                    }
                    break;

                case 'number':
                    if (!is_numeric($value)) {
                        $errors[$name] = $label . ' must be a number.';
                    } else {
                        $data[$name] = $value + 0;
                    }
                    break;

                case 'select':
                case 'radio':
                    $options = $field['options'] ?? [];
                    if (!is_string($value) || !in_array($value, $options, true)) {
                        $errors[$name] = $label . ' has an invalid option.';
                    } else {
                        $data[$name] = $value;
                    }
                    break;

                case 'checkbox':
                    $options = $field['options'] ?? [];
                    $selected = is_array($value) ? $value : [$value];
                    $clean = [];
                    foreach ($selected as $item) {
                        if (is_string($item) && in_array($item, $options, true)) {
                            $clean[] = $item;
                        }
                    }
                    if ($required && $clean === []) {
                        $errors[$name] = $label . ' is required.';
                    } else {
                        $data[$name] = $clean;
                    }
                    break;

                case 'textarea':
                case 'text':
                default:
                    if (!is_string($value) || strlen($value) > 5000) {
                        $errors[$name] = $label . ' is too long.';
                    } else {
                        $data[$name] = $value;
                    }
                    break;
            }
        }

        return ['ok' => $errors === [], 'data' => $data, 'errors' => $errors];
    }

    /**
     * Parse admin field builder POST into structured fields.
     *
     * @param array<string, mixed> $post
     * @return list<array{name: string, label: string, type: string, required: bool, options?: list<string>}>
     */
    public function parseFieldDefinitions(array $post): array
    {
        $labels = $post['field_label'] ?? [];
        $types = $post['field_type'] ?? [];
        $requiredFlags = $post['field_required'] ?? [];
        $optionsRaw = $post['field_options'] ?? [];

        if (!is_array($labels)) {
            return [];
        }

        $fields = [];
        foreach ($labels as $i => $label) {
            $label = trim((string) $label);
            if ($label === '') {
                continue;
            }

            $type = is_array($types) ? (string) ($types[$i] ?? 'text') : 'text';
            $allowed = ['text', 'email', 'textarea', 'number', 'select', 'radio', 'checkbox'];
            if (!in_array($type, $allowed, true)) {
                $type = 'text';
            }

            $name = preg_replace('/[^a-z0-9_]+/', '_', strtolower($label)) ?: 'field_' . $i;
            $name = trim($name, '_');
            if ($name === '') {
                $name = 'field_' . $i;
            }

            // Keep names unique
            $base = $name;
            $n = 2;
            $existing = array_column($fields, 'name');
            while (in_array($name, $existing, true)) {
                $name = $base . '_' . $n;
                $n++;
            }

            $field = [
                'name' => $name,
                'label' => $label,
                'type' => $type,
                'required' => is_array($requiredFlags) && !empty($requiredFlags[$i]),
            ];

            if (in_array($type, ['select', 'radio', 'checkbox'], true)) {
                $optLine = is_array($optionsRaw) ? (string) ($optionsRaw[$i] ?? '') : '';
                $options = array_values(array_filter(array_map('trim', explode(',', $optLine)), static fn ($o) => $o !== ''));
                $field['options'] = $options !== [] ? $options : ['Option 1', 'Option 2'];
            }

            $fields[] = $field;
        }

        return $fields;
    }
}
