<?php

declare(strict_types=1);

namespace App\Models;

use App\Database\Connection;
use PDO;

final class FormRepository
{
    /** @return list<array<string, mixed>> */
    public function allForUser(int $userId): array
    {
        $stmt = Connection::pdo()->prepare(
            'SELECT f.*, (SELECT COUNT(*) FROM submissions s WHERE s.form_id = f.id) AS submission_count
             FROM forms f WHERE f.user_id = ? ORDER BY f.updated_at DESC'
        );
        $stmt->execute([$userId]);
        return $stmt->fetchAll();
    }

    /** @return array<string, mixed>|null */
    public function findById(int $id): ?array
    {
        $stmt = Connection::pdo()->prepare('SELECT * FROM forms WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /** @return array<string, mixed>|null */
    public function findBySlug(string $slug): ?array
    {
        $stmt = Connection::pdo()->prepare('SELECT * FROM forms WHERE slug = ? LIMIT 1');
        $stmt->execute([$slug]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /**
     * @param list<array{name: string, label: string, type: string, required: bool, options?: list<string>}> $fields
     */
    public function create(int $userId, string $title, string $slug, string $description, array $fields, bool $published = true): int
    {
        $stmt = Connection::pdo()->prepare(
            'INSERT INTO forms (user_id, title, slug, description, fields_json, is_published) VALUES (?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $userId,
            $title,
            $slug,
            $description,
            json_encode($fields, JSON_UNESCAPED_UNICODE),
            $published ? 1 : 0,
        ]);

        return (int) Connection::pdo()->lastInsertId();
    }

    /**
     * @param list<array{name: string, label: string, type: string, required: bool, options?: list<string>}> $fields
     */
    public function update(int $id, int $userId, string $title, string $slug, string $description, array $fields, bool $published): bool
    {
        $stmt = Connection::pdo()->prepare(
            'UPDATE forms SET title = ?, slug = ?, description = ?, fields_json = ?, is_published = ? WHERE id = ? AND user_id = ?'
        );
        $stmt->execute([
            $title,
            $slug,
            $description,
            json_encode($fields, JSON_UNESCAPED_UNICODE),
            $published ? 1 : 0,
            $id,
            $userId,
        ]);

        return $stmt->rowCount() > 0;
    }

    public function delete(int $id, int $userId): bool
    {
        $stmt = Connection::pdo()->prepare('DELETE FROM forms WHERE id = ? AND user_id = ?');
        $stmt->execute([$id, $userId]);
        return $stmt->rowCount() > 0;
    }

    public static function slugify(string $title): string
    {
        $slug = strtolower(trim($title));
        $slug = preg_replace('/[^a-z0-9]+/', '-', $slug) ?? '';
        $slug = trim($slug, '-');
        return $slug !== '' ? $slug : 'form-' . bin2hex(random_bytes(3));
    }

    /** @return list<array{name: string, label: string, type: string, required: bool, options?: list<string>}> */
    public static function decodeFields(string $json): array
    {
        $data = json_decode($json, true);
        return is_array($data) ? $data : [];
    }
}
