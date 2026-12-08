<?php

declare(strict_types=1);

class Task
{
    private const FILTER_DONE_MAP = [
        'pending' => 0,
        'done'    => 1,
    ];

    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::getConnection();
    }

    public function getAll(string $filter = 'all'): array
    {
        $sql = 'SELECT id, title, done, created_at FROM tasks';
        $params = [];

        if (isset(self::FILTER_DONE_MAP[$filter])) {
            $sql .= ' WHERE done = :done';
            $params['done'] = self::FILTER_DONE_MAP[$filter];
        }

        $stmt = $this->pdo->prepare($sql . ' ORDER BY created_at DESC, id DESC');
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    public function getCounts(): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT
                COUNT(*) AS total,
                SUM(CASE WHEN done = 0 THEN 1 ELSE 0 END) AS pending,
                SUM(CASE WHEN done = 1 THEN 1 ELSE 0 END) AS done
             FROM tasks'
        );
        $stmt->execute();
        $row = $stmt->fetch();

        return [
            'all'     => (int) ($row['total'] ?? 0),
            'pending' => (int) ($row['pending'] ?? 0),
            'done'    => (int) ($row['done'] ?? 0),
        ];
    }

    public function getById(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT id, title, done, created_at FROM tasks WHERE id = :id');
        $stmt->execute(['id' => $id]);
        $task = $stmt->fetch();

        return $task !== false ? $task : null;
    }

    public function add(string $title): int
    {
        $stmt = $this->pdo->prepare('INSERT INTO tasks (title) VALUES (:title)');
        $stmt->execute(['title' => $title]);

        return (int) $this->pdo->lastInsertId();
    }

    public function update(int $id, string $title): bool
    {
        $stmt = $this->pdo->prepare('UPDATE tasks SET title = :title WHERE id = :id');
        $stmt->execute(['id' => $id, 'title' => $title]);

        return $stmt->rowCount() > 0;
    }

    public function toggleDone(int $id): bool
    {
        $stmt = $this->pdo->prepare('UPDATE tasks SET done = 1 - done WHERE id = :id');
        $stmt->execute(['id' => $id]);

        return $stmt->rowCount() > 0;
    }

    public function delete(int $id): bool
    {
        $stmt = $this->pdo->prepare('DELETE FROM tasks WHERE id = :id');
        $stmt->execute(['id' => $id]);

        return $stmt->rowCount() > 0;
    }
}
