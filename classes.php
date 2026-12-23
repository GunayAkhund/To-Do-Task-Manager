<?php
abstract class Lookup {
    protected const TABLE = '', KEY = '';
    /** @return array<int,string> id => label */
    public static function all(PDO $db): array {
        return $db->query('SELECT ' . static::KEY . ', label FROM ' . static::TABLE . ' ORDER BY ' . static::KEY)
                  ->fetchAll(PDO::FETCH_KEY_PAIR);
    }
}
class Category extends Lookup { protected const TABLE = 'TYPE', KEY = 'typeID'; }
class Status extends Lookup { protected const TABLE = 'STATUS', KEY = 'statusID'; const DONE = 3; }
class Priority extends Lookup { protected const TABLE = 'PRIORITY', KEY = 'priorityID'; }
class Difficulty extends Lookup { protected const TABLE = 'DIFFICULTY', KEY = 'difficultyID'; }
class Tag extends Lookup { protected const TABLE = 'TAG', KEY = 'tagID'; }

class Task {
    const SORTS = ['deadline' => 't.deadline', 
    'title' => 't.title', 
    'priority' => 't.priorityID', 
    'status' => 't.statusID'];
    public function __construct(private PDO $db) {}

    /** Builds the WHERE clause shared by dashboard, statistics and export */
    public static function where(array $f): array {
        $sql = ' WHERE 1=1'; $p = [];
        $rules = ['type' => 't.typeID = ?', 'status' => 't.statusID = ?', 'priority' => 't.priorityID = ?',
                  'from' => 't.deadline >= ?', 'to' => 't.deadline <= ?',
                  'tag' => 't.taskID IN (SELECT taskID FROM TASK_TAG WHERE tagID = ?)'];
        foreach ($rules as $key => $rule)
            if (!empty($f[$key])) { $sql .= " AND $rule"; $p[] = $f[$key]; }
        if (!empty($f['q'])) {
            $sql .= ' AND (t.title LIKE ? OR t.description LIKE ?)';
            array_push($p, "%{$f['q']}%", "%{$f['q']}%");
        }
        return [$sql, $p];
    }
    private function run(string $sql, array $p = []): PDOStatement {
        $s = $this->db->prepare($sql); $s->execute($p); return $s;
    }
    public function search(array $f): array {
        [$where, $p] = self::where($f);
        $order = self::SORTS[$f['sort'] ?? ''] ?? 't.deadline';
        return $this->run("SELECT t.*, c.label type, s.label status, pr.label priority, d.label difficulty,
              GROUP_CONCAT(g.label ORDER BY g.label SEPARATOR ', ') tags
            FROM TASK t JOIN TYPE c USING(typeID) JOIN STATUS s USING(statusID)
              JOIN PRIORITY pr USING(priorityID) JOIN DIFFICULTY d USING(difficultyID)
              LEFT JOIN TASK_TAG tt ON tt.taskID = t.taskID LEFT JOIN TAG g ON g.tagID = tt.tagID
            $where GROUP BY t.taskID ORDER BY $order", $p)->fetchAll();
    }
    public function find(int $id): ?array {
        $task = $this->run('SELECT * FROM TASK WHERE taskID = ?', [$id])->fetch();
        if (!$task) return null;
        $task['tags'] = $this->run('SELECT tagID FROM TASK_TAG WHERE taskID = ?', [$id])->fetchAll(PDO::FETCH_COLUMN);
        return $task;
    }
    public function save(array $d, array $tags, int $id = 0): void {
        $this->db->beginTransaction();
        $values = [$d['title'], $d['description'], $d['deadline'] ?: null, $d['typeID'], $d['priorityID'], $d['difficultyID']];
        if ($id) {
            $this->run('UPDATE TASK SET title=?, description=?, deadline=?, typeID=?, priorityID=?, difficultyID=? WHERE taskID=?', [...$values, $id]);
        } else {
            $this->run('INSERT INTO TASK (title, description, deadline, typeID, priorityID, difficultyID, statusID) VALUES (?,?,?,?,?,?,?)', [...$values, $d['statusID']]);
            $id = (int)$this->db->lastInsertId();
        }
        $this->setStatus($id, (int)$d['statusID']);
        $this->run('DELETE FROM TASK_TAG WHERE taskID = ?', [$id]);
        foreach ($tags as $tag) $this->run('INSERT INTO TASK_TAG VALUES (?,?)', [$id, $tag]);
        $this->db->commit();
    }
    public function setStatus(int $id, int $status): void {
        $this->run('UPDATE TASK SET statusID = ?, completed_at = IF(? = 3, COALESCE(completed_at, NOW()), NULL) WHERE taskID = ?', [$status, $status, $id]);
    }
    public function delete(int $id): void { $this->run('DELETE FROM TASK WHERE taskID = ?', [$id]); }

    public function countBy(string $table, string $key, array $f): array {
        [$where, $p] = self::where($f); // $table and $key come from code only, never from the user
        return $this->run("SELECT l.label, COUNT(*) FROM TASK t JOIN $table l USING($key) $where GROUP BY l.$key, l.label ORDER BY l.$key", $p)->fetchAll(PDO::FETCH_KEY_PAIR);
    }
    public function summary(array $f): array {
        [$where, $p] = self::where($f);
        return $this->run("SELECT COUNT(*) total, COALESCE(SUM(t.statusID = 3),0) done,
            COALESCE(SUM(t.statusID <> 3 AND t.deadline < CURDATE()),0) overdue,
            COALESCE(SUM(t.statusID <> 3 AND t.deadline BETWEEN CURDATE() AND CURDATE() + INTERVAL 7 DAY),0) upcoming
            FROM TASK t $where", $p)->fetch();
    }
    public function monthly(array $f): array {
        [$where, $p] = self::where($f);
        return $this->run("SELECT DATE_FORMAT(t.completed_at, '%Y-%m') m, COUNT(*) FROM TASK t $where AND t.completed_at IS NOT NULL GROUP BY m ORDER BY m", $p)->fetchAll(PDO::FETCH_KEY_PAIR);
    }
}
