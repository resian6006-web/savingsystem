<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';

final class FileDatabase
{
    private string $path;
    private array $data;
    private int $lastInsertId = 0;

    public function __construct()
    {
        $dir = __DIR__ . '/storage';
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }
        $this->path = DATA_STORE_FILE;
        $this->data = $this->loadData();
        $this->save();
    }

    public function lastInsertId(): string
    {
        return (string) $this->lastInsertId;
    }

    public function selectOne(string $sql, array $params = []): ?array
    {
        if (str_contains($sql, 'COUNT(*) AS total FROM users')) {
            return ['total' => count($this->data['users'])];
        }

        if (str_contains($sql, 'FROM users WHERE email')) {
            return $this->findBy('users', 'email', (string) $params[0]);
        }

        if (str_contains($sql, 'FROM members WHERE username')) {
            return $this->findBy('members', 'username', (string) $params[0]);
        }

        if (str_contains($sql, 'FROM users LEFT JOIN groups') && str_contains($sql, 'WHERE users.id')) {
            $user = $this->findBy('users', 'id', (int) $params[0]);
            if (!$user) {
                return null;
            }
            $group = $user['group_id'] ? $this->findBy('groups', 'id', (int) $user['group_id']) : null;
            $user['group_name'] = $group['name'] ?? null;
            return $user;
        }

        if (preg_match('/SELECT group_id FROM ([a-z_]+) WHERE id = \?/', $sql, $match)) {
            $record = $this->findBy($match[1], 'id', (int) $params[0]);
            return $record ? ['group_id' => $record['group_id'] ?? 0] : null;
        }

        if (str_contains($sql, 'SELECT * FROM members WHERE id')) {
            return $this->findBy('members', 'id', (int) $params[0]);
        }

        if (str_contains($sql, 'FROM members JOIN groups') && str_contains($sql, 'members.id')) {
            $member = $this->findBy('members', 'id', (int) $params[0]);
            return $member ? $this->withGroup($member) : null;
        }

        return null;
    }

    public function selectAll(string $sql, array $params = []): array
    {
        if (str_starts_with($sql, 'SELECT * FROM groups')) {
            return $this->sortBy($this->data['groups'], 'name');
        }

        if (str_contains($sql, 'FROM users LEFT JOIN groups') && str_contains($sql, 'users.role = "group_admin"')) {
            $rows = array_filter($this->data['users'], fn($user) => $user['role'] === 'group_admin');
            return $this->sortBy(array_map(fn($user) => $this->withGroup($user), $rows), 'created_at', true);
        }

        if (str_contains($sql, 'FROM members JOIN groups')) {
            $rows = $this->scope($this->data['members'], $params);
            return $this->sortBy(array_map(fn($member) => $this->withGroup($member), $rows), 'name');
        }

        if (str_contains($sql, 'FROM contributions JOIN members')) {
            $rows = $this->scope($this->data['contributions'], $params);
            $rows = array_map(fn($row) => $this->withMemberAndGroup($row), $rows);
            return $this->sortBy($rows, 'paid_on', true);
        }

        if (str_contains($sql, 'FROM loans JOIN members')) {
            $rows = $this->scope($this->data['loans'], $params);
            $rows = array_map(function ($row) {
                $row = $this->withMemberAndGroup($row);
                $row['status'] = $row['status'] ?? 'Approved';
                $row['balance'] = $row['principal'] + ($row['principal'] * $row['interest_rate'] / 100) - $row['repaid'];
                return $row;
            }, $rows);
            return $this->sortBy($rows, 'due_on');
        }

        if (str_contains($sql, 'FROM meetings JOIN groups')) {
            $rows = $this->scope($this->data['meetings'], $params);
            return $this->sortBy(array_map(fn($meeting) => $this->withGroup($meeting), $rows), 'meeting_on');
        }

        if (str_contains($sql, 'FROM fines JOIN members')) {
            $rows = $this->scope($this->data['fines'], $params);
            $rows = array_map(fn($row) => $this->withMemberAndGroup($row), $rows);
            return $this->sortBy($rows, 'created_at', true);
        }

        if (str_contains($sql, 'FROM borrow_items')) {
            $rows = $this->scope($this->data['borrow_items'], $params);
            return $this->sortBy(array_map(fn($item) => $this->withGroup($item), $rows), 'created_at', true);
        }

        if (str_contains($sql, 'FROM system_logs')) {
            return array_slice($this->sortBy($this->data['system_logs'], 'created_at', true), 0, 40);
        }

        if (str_contains($sql, 'FROM contributions WHERE member_id')) {
            $rows = array_filter($this->data['contributions'], fn($row) => (int) $row['member_id'] === (int) $params[0]);
            return $this->sortBy($rows, 'paid_on', true);
        }

        if (str_contains($sql, 'FROM loans WHERE member_id')) {
            $rows = array_filter($this->data['loans'], fn($row) => (int) $row['member_id'] === (int) $params[0]);
            $rows = array_map(function ($row) {
                $row['status'] = $row['status'] ?? 'Approved';
                $row['balance'] = $row['principal'] + ($row['principal'] * $row['interest_rate'] / 100) - $row['repaid'];
                return $row;
            }, $rows);
            return $this->sortBy($rows, 'due_on');
        }

        if (str_contains($sql, 'FROM fines WHERE member_id')) {
            $rows = array_filter($this->data['fines'], fn($row) => (int) $row['member_id'] === (int) $params[0]);
            return $this->sortBy($rows, 'created_at', true);
        }

        return [];
    }

    public function execute(string $sql, array $params = []): void
    {
        if (str_starts_with($sql, 'INSERT INTO users')) {
            if (str_contains($sql, 'group_id')) {
                $this->insert('users', [
                    'group_id' => (int) $params[0],
                    'name' => $params[1],
                    'email' => $params[2],
                    'phone' => $params[3],
                    'password_hash' => $params[4],
                    'role' => 'group_admin',
                ]);
            } else {
                $this->insert('users', [
                    'group_id' => null,
                    'name' => $params[0],
                    'email' => $params[1],
                    'phone' => $params[2],
                    'password_hash' => $params[3],
                    'role' => 'superadmin',
                ]);
            }
            return;
        }

        if (str_starts_with($sql, 'INSERT INTO groups')) {
            $this->insert('groups', ['name' => $params[0], 'location' => $params[1]]);
            return;
        }

        if (str_starts_with($sql, 'INSERT INTO system_logs')) {
            $this->insert('system_logs', ['user_id' => $params[0], 'role' => $params[1], 'action' => $params[2], 'details' => $params[3]]);
            return;
        }

        if (str_starts_with($sql, 'UPDATE groups')) {
            $this->update('groups', (int) $params[2], ['name' => $params[0], 'location' => $params[1]]);
            return;
        }

        if (str_starts_with($sql, 'UPDATE users SET password_hash')) {
            $this->update('users', (int) $params[1], ['password_hash' => $params[0]]);
            return;
        }

        if (str_starts_with($sql, 'UPDATE loans SET status')) {
            $this->update('loans', (int) $params[1], ['status' => $params[0]]);
            return;
        }

        if (preg_match('/DELETE FROM ([a-z_]+) WHERE id = \?/', $sql, $match)) {
            $this->delete($match[1], (int) $params[0]);
            return;
        }

        $map = [
            'members' => ['insert' => ['group_id', 'name', 'phone', 'national_id', 'status', 'joined', 'username', 'password_plain', 'password_hash'], 'update' => ['name', 'phone', 'national_id', 'status', 'joined', 'password_plain', 'password_hash']],
            'contributions' => ['insert' => ['group_id', 'member_id', 'type', 'amount', 'paid_on'], 'update' => ['member_id', 'type', 'amount', 'paid_on']],
            'loans' => ['insert' => ['group_id', 'member_id', 'principal', 'interest_rate', 'repaid', 'due_on', 'status'], 'update' => ['member_id', 'principal', 'interest_rate', 'repaid', 'due_on']],
            'meetings' => ['insert' => ['group_id', 'title', 'meeting_on', 'venue', 'agenda'], 'update' => ['title', 'meeting_on', 'venue', 'agenda']],
            'fines' => ['insert' => ['group_id', 'member_id', 'reason', 'amount', 'status'], 'update' => ['member_id', 'reason', 'amount', 'status']],
            'borrow_items' => ['insert' => ['group_id', 'name', 'price', 'description'], 'update' => ['name', 'price', 'description']],
        ];

        foreach ($map as $table => $fields) {
            if (str_starts_with($sql, 'INSERT INTO ' . $table)) {
                $this->insert($table, array_combine($fields['insert'], $params));
                return;
            }

            if (str_starts_with($sql, 'UPDATE ' . $table)) {
                $id = (int) end($params);
                $values = array_slice($params, 0, -1);
                $this->update($table, $id, array_combine($fields['update'], $values));
                return;
            }
        }
    }

    private function emptyData(): array
    {
        return [
            'groups' => [],
            'users' => [],
            'members' => [],
            'contributions' => [],
            'loans' => [],
            'meetings' => [],
            'fines' => [],
            'borrow_items' => [],
            'system_logs' => [],
            'counters' => [
                'groups' => 0,
                'users' => 0,
                'members' => 0,
                'contributions' => 0,
                'loans' => 0,
                'meetings' => 0,
                'fines' => 0,
                'borrow_items' => 0,
                'system_logs' => 0,
            ],
        ];
    }

    private function loadData(): array
    {
        if (is_file($this->path)) {
            return $this->normalizeData($this->decodeStore((string) file_get_contents($this->path)));
        }

        if (is_file(LEGACY_JSON_STORE_FILE)) {
            $data = json_decode((string) file_get_contents(LEGACY_JSON_STORE_FILE), true) ?: $this->emptyData();
            return $this->normalizeData($data);
        }

        return $this->emptyData();
    }

    private function decodeStore(string $contents): array
    {
        $json = trim($contents);
        $json = preg_replace('/^window\.otimongDatabase\s*=\s*/', '', $json) ?? $json;
        $json = preg_replace('/;\s*$/', '', $json) ?? $json;

        return json_decode($json, true) ?: $this->emptyData();
    }

    private function normalizeData(array $data): array
    {
        $data = array_replace_recursive($this->emptyData(), $data);
        foreach ($data['loans'] as &$loan) {
            $loan['status'] ??= 'Approved';
        }
        unset($loan);

        foreach ($data['members'] as &$member) {
            $member['username'] ??= $this->nextMemberUsername((int) ($member['group_id'] ?? 0), (int) ($member['id'] ?? 0));
            $member['password_plain'] ??= $this->defaultMemberPassword($member);
            $member['password_hash'] ??= password_hash((string) $member['password_plain'], PASSWORD_DEFAULT);
        }
        unset($member);

        return $data;
    }

    private function save(): void
    {
        $json = json_encode($this->data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
        file_put_contents($this->path, "window.otimongDatabase = {$json};\n");
    }

    private function insert(string $table, array $record): void
    {
        $this->data['counters'][$table]++;
        $record['id'] = $this->data['counters'][$table];
        $record['created_at'] = date('Y-m-d H:i:s');
        $this->lastInsertId = $record['id'];
        $this->data[$table][] = $record;
        $this->save();
    }

    private function update(string $table, int $id, array $values): void
    {
        foreach ($this->data[$table] as &$record) {
            if ((int) $record['id'] === $id) {
                $record = array_merge($record, $values);
                break;
            }
        }
        $this->save();
    }

    private function delete(string $table, int $id): void
    {
        if ($table === 'groups') {
            $this->deleteGroup($id);
            $this->save();
            return;
        }

        $this->data[$table] = array_values(array_filter($this->data[$table], fn($record) => (int) $record['id'] !== $id));
        $this->save();
    }

    private function deleteGroup(int $id): void
    {
        $this->data['groups'] = array_values(array_filter($this->data['groups'], fn($record) => (int) $record['id'] !== $id));
        foreach (['users', 'members', 'contributions', 'loans', 'meetings', 'fines', 'borrow_items'] as $table) {
            $this->data[$table] = array_values(array_filter($this->data[$table], fn($record) => (int) ($record['group_id'] ?? 0) !== $id));
        }
    }

    private function findBy(string $table, string $field, mixed $value): ?array
    {
        foreach ($this->data[$table] ?? [] as $record) {
            if ((string) ($record[$field] ?? '') === (string) $value) {
                return $record;
            }
        }
        return null;
    }

    private function scope(array $rows, array $params): array
    {
        if (!$params) {
            return array_values($rows);
        }
        return array_values(array_filter($rows, fn($row) => (int) $row['group_id'] === (int) $params[0]));
    }

    private function withGroup(array $row): array
    {
        $group = !empty($row['group_id']) ? $this->findBy('groups', 'id', (int) $row['group_id']) : null;
        $row['group_name'] = $group['name'] ?? '';
        return $row;
    }

    private function withMemberAndGroup(array $row): array
    {
        $member = $this->findBy('members', 'id', (int) $row['member_id']);
        $row['member_name'] = $member['name'] ?? '';
        return $this->withGroup($row);
    }

    private function sortBy(array $rows, string $field, bool $desc = false): array
    {
        usort($rows, fn($a, $b) => $desc
            ? strcmp((string) ($b[$field] ?? ''), (string) ($a[$field] ?? ''))
            : strcmp((string) ($a[$field] ?? ''), (string) ($b[$field] ?? '')));
        return array_values($rows);
    }

    private function nextMemberUsername(int $groupId, int $fallback): string
    {
        $groupPart = str_pad((string) ($groupId % 1000), 3, '0', STR_PAD_LEFT);
        $sequence = max($fallback, 1);
        do {
            $username = $groupPart . str_pad((string) ($sequence % 1000), 3, '0', STR_PAD_LEFT);
            $sequence++;
        } while ($this->findBy('members', 'username', $username));

        return $username;
    }

    private function defaultMemberPassword(array $member): string
    {
        $digits = preg_replace('/\D+/', '', (string) ($member['phone'] ?? '')) ?: '123456';
        return substr(str_pad($digits, 6, '0', STR_PAD_LEFT), -6);
    }
}

function db(): FileDatabase
{
    static $db = null;

    if ($db !== null) {
        return $db;
    }

    $db = new FileDatabase();
    return $db;
}

function fetch_one(string $sql, array $params = []): ?array
{
    return db()->selectOne($sql, $params);
}

function fetch_all(string $sql, array $params = []): array
{
    return db()->selectAll($sql, $params);
}

function execute_sql(string $sql, array $params = []): void
{
    db()->execute($sql, $params);
}
