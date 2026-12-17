<?php

declare(strict_types=1);

namespace App\Models;

use App\Database\Connection;

final class SubmissionRepository
{
    /** @param array<string, mixed> $payload */
    public function create(int $formId, array $payload, ?string $ip, ?string $userAgent): int
    {
        $stmt = Connection::pdo()->prepare(
            'INSERT INTO submissions (form_id, payload_json, ip_address, user_agent) VALUES (?, ?, ?, ?)'
        );
        $stmt->execute([
            $formId,
            json_encode($payload, JSON_UNESCAPED_UNICODE),
            $ip,
            $userAgent !== null ? substr($userAgent, 0, 512) : null,
        ]);

        return (int) Connection::pdo()->lastInsertId();
    }

    /** @return list<array<string, mixed>> */
    public function forForm(int $formId): array
    {
        $stmt = Connection::pdo()->prepare(
            'SELECT * FROM submissions WHERE form_id = ? ORDER BY created_at DESC, id DESC'
        );
        $stmt->execute([$formId]);
        return $stmt->fetchAll();
    }

    public function countForForm(int $formId): int
    {
        $stmt = Connection::pdo()->prepare('SELECT COUNT(*) FROM submissions WHERE form_id = ?');
        $stmt->execute([$formId]);
        return (int) $stmt->fetchColumn();
    }
}
