<?php

declare(strict_types=1);

namespace Tests;

use App\Services\CsvExporter;
use PHPUnit\Framework\TestCase;

final class CsvExporterTest extends TestCase
{
    public function testExportsHeadersAndRows(): void
    {
        $csv = (new CsvExporter())->export(
            [
                ['name' => 'email', 'label' => 'Email'],
                ['name' => 'tags', 'label' => 'Tags'],
            ],
            [
                [
                    'id' => 7,
                    'created_at' => '2026-03-17 10:00:00',
                    'payload_json' => json_encode(['email' => 'a@example.com', 'tags' => ['x', 'y']]),
                ],
            ]
        );

        $this->assertStringContainsString('id,submitted_at,Email,Tags', $csv);
        $this->assertStringContainsString('a@example.com', $csv);
        $this->assertStringContainsString('x; y', $csv);
    }
}
