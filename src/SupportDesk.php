<?php
declare(strict_types=1);

final class SupportDesk
{
    public const MODULES = ['Procurement', 'Inventory', 'Finance'];
    public const PRIORITIES = ['Low' => 72, 'Normal' => 24, 'High' => 8, 'Critical' => 2];
    public const TRANSITIONS = [
        'Open' => ['Investigating'],
        'Investigating' => ['Waiting', 'Resolved'],
        'Waiting' => ['Investigating', 'Resolved'],
        'Resolved' => ['Investigating'],
    ];

    public function __construct(private PDO $db)
    {
        $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $db->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        $db->exec('PRAGMA foreign_keys = ON; PRAGMA busy_timeout = 5000');
        $db->exec(file_get_contents(__DIR__ . '/schema.sql'));
    }

    public function find(string $email): ?array
    {
        $query = $this->db->prepare('SELECT * FROM users WHERE email = ?');
        $query->execute([strtolower(trim($email))]);
        return $query->fetch() ?: null;
    }

    public function create(string $title, string $module, string $priority, string $evidence, int $actor): int
    {
        $title = trim($title);
        $evidence = trim($evidence);
        if ($title === '' || strlen($title) > 120 || !in_array($module, self::MODULES, true) ||
            !isset(self::PRIORITIES[$priority]) || $evidence === '' || strlen($evidence) > 4000) {
            throw new DomainException('Enter a title, module, priority and reproduction details.');
        }
        $now = time();
        return $this->transaction(function () use ($title, $module, $priority, $evidence, $actor, $now): int {
            $query = $this->db->prepare(
                'INSERT INTO tickets(title,module,priority,status,reporter_id,due_at,created_at) VALUES(?,?,?,\'Open\',?,?,?)'
            );
            $query->execute([$title, $module, $priority, $actor, $now + self::PRIORITIES[$priority] * 3600, $now]);
            $id = (int) $this->db->lastInsertId();
            $this->event($id, $actor, 'Reported', $evidence);
            return $id;
        });
    }

    public function visible(array $actor, string $status = '', string $module = ''): array
    {
        $query = $this->db->prepare(
            'SELECT * FROM tickets WHERE (? = \'agent\' OR reporter_id = ?) AND (? = \'\' OR status = ?) AND (? = \'\' OR module = ?) ' .
            'ORDER BY CASE WHEN status = \'Resolved\' THEN 1 ELSE 0 END, due_at, id DESC LIMIT 100'
        );
        $query->execute([$actor['role'], $actor['id'], $status, $status, $module, $module]);
        return $query->fetchAll();
    }

    public function ticket(int $id, array $actor): array
    {
        $query = $this->db->prepare('SELECT * FROM tickets WHERE id = ? AND (? = \'agent\' OR reporter_id = ?)');
        $query->execute([$id, $actor['role'], $actor['id']]);
        return $query->fetch() ?: throw new OutOfBoundsException('Ticket unavailable.');
    }

    public function history(int $id, array $actor): array
    {
        $this->ticket($id, $actor);
        $query = $this->db->prepare(
            'SELECT events.*, users.email FROM events JOIN users ON users.id = events.actor_id WHERE ticket_id = ? ORDER BY events.id'
        );
        $query->execute([$id]);
        return $query->fetchAll();
    }

    public function update(int $id, array $actor, string $next, string $note): void
    {
        $note = trim($note);
        if ($note === '' || strlen($note) > 4000) throw new DomainException('Enter an investigation or resolution note.');
        $this->transaction(function () use ($id, $actor, $next, $note): void {
            $ticket = $this->ticket($id, $actor);
            if ($next === '') {
                $this->event($id, (int) $actor['id'], 'Comment', $note);
                return;
            }
            if ($actor['role'] !== 'agent' || !in_array($next, self::TRANSITIONS[$ticket['status']], true)) {
                throw new DomainException('This status change is unavailable.');
            }
            $update = $this->db->prepare('UPDATE tickets SET status = ? WHERE id = ? AND status = ?');
            $update->execute([$next, $id, $ticket['status']]);
            if ($update->rowCount() !== 1) throw new DomainException('The ticket changed. Reload and try again.');
            $this->event($id, (int) $actor['id'], $ticket['status'] . ' to ' . $next, $note);
        });
    }

    private function event(int $ticket, int $actor, string $type, string $note): void
    {
        $query = $this->db->prepare('INSERT INTO events(ticket_id,actor_id,type,note,created_at) VALUES(?,?,?,?,?)');
        $query->execute([$ticket, $actor, $type, $note, time()]);
    }

    private function transaction(callable $action): mixed
    {
        $this->db->beginTransaction();
        try {
            $result = $action();
            $this->db->commit();
            return $result;
        } catch (Throwable $error) {
            $this->db->rollBack();
            throw $error;
        }
    }
}
