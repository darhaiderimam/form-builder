<?php

declare(strict_types=1);

namespace App\Services;

final class CsvExporter
{
    /**
     * @param list<array{name: string, label: string}> $fields
     * @param list<array<string, mixed>> $submissions rows with payload_json and created_at
     */
    public function export(array $fields, array $submissions): string
    {
        $handle = fopen('php://temp', 'r+');
        if ($handle === false) {
            return '';
        }

        $headers = ['id', 'submitted_at'];
        foreach ($fields as $field) {
            $headers[] = $field['label'] ?? $field['name'];
        }
        fputcsv($handle, $headers);

        foreach ($submissions as $row) {
            $payload = json_decode((string) ($row['payload_json'] ?? '{}'), true);
            if (!is_array($payload)) {
                $payload = [];
            }

            $line = [
                $row['id'] ?? '',
                $row['created_at'] ?? '',
            ];

            foreach ($fields as $field) {
                $name = $field['name'];
                $value = $payload[$name] ?? '';
                if (is_array($value)) {
                    $value = implode('; ', $value);
                }
                $line[] = is_scalar($value) ? (string) $value : '';
            }

            fputcsv($handle, $line);
        }

        rewind($handle);
        $csv = stream_get_contents($handle) ?: '';
        fclose($handle);

        return $csv;
    }
}
