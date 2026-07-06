<?php
declare(strict_types=1);

$sessionPath = __DIR__ . '/storage/sessions';
if (!is_dir($sessionPath)) {
    mkdir($sessionPath, 0775, true);
}
session_save_path($sessionPath);
session_start();
require_once __DIR__ . '/db.php';

function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function money(float|int|string $amount): string
{
    return 'KES ' . number_format((float) $amount, 0);
}

function current_user(): ?array
{
    if (empty($_SESSION['user_id'])) {
        return null;
    }

    return fetch_one(
        'SELECT users.*, groups.name AS group_name FROM users LEFT JOIN groups ON groups.id = users.group_id WHERE users.id = ?',
        [$_SESSION['user_id']]
    );
}

function current_member(): ?array
{
    if (empty($_SESSION['member_id'])) {
        return null;
    }

    return fetch_one(
        'SELECT members.*, groups.name AS group_name FROM members JOIN groups ON groups.id = members.group_id WHERE members.id = ?',
        [$_SESSION['member_id']]
    );
}

function require_login(): array
{
    $user = current_user();
    if (!$user) {
        header('Location: ?page=welcome');
        exit;
    }
    return $user;
}

function is_first_user(): bool
{
    try {
        $row = fetch_one('SELECT COUNT(*) AS total FROM users');
        return (int) $row['total'] === 0;
    } catch (Throwable) {
        return true;
    }
}

function group_clause(array $user): array
{
    if ($user['role'] === 'superadmin') {
        return ['', []];
    }

    return [' WHERE group_id = ? ', [(int) $user['group_id']]];
}

function ensure_group_access(array $user, int $groupId): void
{
    if ($user['role'] !== 'superadmin' && (int) $user['group_id'] !== $groupId) {
        http_response_code(403);
        exit('Forbidden');
    }
}

function redirect_app(string $tab = 'dashboard'): never
{
    header('Location: ?page=app&tab=' . urlencode($tab));
    exit;
}

function app_error(): ?string
{
    return $_SESSION['flash_error'] ?? null;
}

function app_success(): ?string
{
    return $_SESSION['flash_success'] ?? null;
}

function flash(string $type, string $message): void
{
    $_SESSION[$type === 'error' ? 'flash_error' : 'flash_success'] = $message;
}

function clear_flash(): void
{
    unset($_SESSION['flash_error'], $_SESSION['flash_success']);
}

function member_options(array $members, ?int $selected = null): string
{
    $html = '';
    foreach ($members as $member) {
        $choice = (int) $member['id'] === $selected ? ' selected' : '';
        $html .= '<option value="' . (int) $member['id'] . '"' . $choice . '>' . e($member['name']) . '</option>';
    }
    return $html;
}

function selected(string $actual, string $expected): string
{
    return $actual === $expected ? ' selected' : '';
}

function checked(string $actual, string $expected): string
{
    return $actual === $expected ? ' checked' : '';
}

function loan_status_class(string $status): string
{
    return match ($status) {
        'Pending' => 'warn',
        'Rejected' => 'risk',
        default => '',
    };
}

function record_group_id(string $table, int $id): int
{
    $record = fetch_one("SELECT group_id FROM {$table} WHERE id = ?", [$id]);
    return $record ? (int) $record['group_id'] : 0;
}

function valid_phone(string $phone): bool
{
    return (bool) preg_match('/^\d{10}$/', $phone);
}

function generate_member_username(int $groupId): string
{
    $members = fetch_all('SELECT members.*, groups.name AS group_name FROM members JOIN groups ON groups.id = members.group_id WHERE group_id = ? ORDER BY members.name', [$groupId]);
    $used = array_flip(array_map(fn($member) => (string) ($member['username'] ?? ''), $members));
    $groupPart = str_pad((string) ($groupId % 1000), 3, '0', STR_PAD_LEFT);
    $sequence = count($members) + 1;

    do {
        $username = $groupPart . str_pad((string) ($sequence % 1000), 3, '0', STR_PAD_LEFT);
        $sequence++;
    } while (isset($used[$username]));

    return $username;
}

function log_system(array $user, string $action, string $details): void
{
    execute_sql('INSERT INTO system_logs (user_id, role, action, details) VALUES (?, ?, ?, ?)', [
        (int) $user['id'],
        (string) $user['role'],
        $action,
        $details,
    ]);
}

function member_count_for_group(int $groupId): int
{
    return count(fetch_all('SELECT members.*, groups.name AS group_name FROM members JOIN groups ON groups.id = members.group_id WHERE group_id = ? ORDER BY members.name', [$groupId]));
}

function handle_post(?array $user, ?array $member): void
{
    $action = $_POST['action'] ?? '';

    if ($action === 'login') {
        $identifier = trim($_POST['identifier'] ?? $_POST['email'] ?? '');
        $login = fetch_one('SELECT * FROM users WHERE email = ?', [$identifier]);
        if ($login && password_verify((string) $_POST['password'], $login['password_hash'])) {
            $_SESSION['user_id'] = (int) $login['id'];
            unset($_SESSION['member_id']);
            redirect_app();
        }

        $memberLogin = fetch_one('SELECT * FROM members WHERE username = ?', [$identifier]);
        if ($memberLogin && password_verify((string) $_POST['password'], $memberLogin['password_hash'])) {
            $_SESSION['member_id'] = (int) $memberLogin['id'];
            unset($_SESSION['user_id']);
            redirect_app('member_dashboard');
        }

        flash('error', 'Invalid username, email, or password.');
        header('Location: ?page=login');
        exit;
    }

    if ($action === 'signup') {
        flash('error', 'Superadmin signup is disabled. Use the existing superadmin account.');
        header('Location: ?page=login');
        exit;
    }

    if ($action === 'logout') {
        session_destroy();
        header('Location: ?page=welcome');
        exit;
    }

    if ($member) {
        http_response_code(403);
        exit('Forbidden');
    }

    if (!$user) {
        header('Location: ?page=login');
        exit;
    }

    if ($action === 'create_admin') {
        if ($user['role'] !== 'superadmin') {
            http_response_code(403);
            exit('Forbidden');
        }
        $phone = trim($_POST['phone'] ?? '');
        if (!valid_phone($phone)) {
            flash('error', 'Phone number must be exactly 10 digits.');
            redirect_app('superadmin');
        }

        execute_sql('INSERT INTO groups (name, location) VALUES (?, ?)', [
            trim($_POST['group_name'] ?? ''),
            trim($_POST['location'] ?? ''),
        ]);
        $groupId = (int) db()->lastInsertId();
        execute_sql(
            'INSERT INTO users (group_id, name, email, phone, password_hash, role) VALUES (?, ?, ?, ?, ?, "group_admin")',
            [
                $groupId,
                trim($_POST['admin_name'] ?? ''),
                trim($_POST['email'] ?? ''),
                $phone,
                password_hash((string) $_POST['password'], PASSWORD_DEFAULT),
            ]
        );
        log_system($user, 'Created group admin', 'Created ' . trim($_POST['admin_name'] ?? '') . ' for ' . trim($_POST['group_name'] ?? ''));
        flash('success', 'Group admin created.');
        redirect_app('superadmin');
    }

    if ($action === 'save_group') {
        if ($user['role'] !== 'superadmin') {
            http_response_code(403);
            exit('Forbidden');
        }
        $id = (int) ($_POST['id'] ?? 0);
        if ($id > 0) {
            execute_sql('UPDATE groups SET name = ?, location = ? WHERE id = ?', [
                trim($_POST['name'] ?? ''),
                trim($_POST['location'] ?? ''),
                $id,
            ]);
            log_system($user, 'Updated group', 'Updated group #' . $id);
            flash('success', 'Group updated.');
        }
        redirect_app('superadmin');
    }

    if ($action === 'change_password') {
        $currentPassword = (string) ($_POST['current_password'] ?? '');
        $newPassword = (string) ($_POST['new_password'] ?? '');
        $confirmPassword = (string) ($_POST['confirm_password'] ?? '');

        if (!password_verify($currentPassword, $user['password_hash'])) {
            flash('error', 'Current password is not correct.');
            redirect_app('superadmin');
        }

        if (strlen($newPassword) < 6 || $newPassword !== $confirmPassword) {
            flash('error', 'New passwords must match and be at least 6 characters.');
            redirect_app('superadmin');
        }

        execute_sql('UPDATE users SET password_hash = ? WHERE id = ?', [
            password_hash($newPassword, PASSWORD_DEFAULT),
            (int) $user['id'],
        ]);
        flash('success', 'Password changed.');
        redirect_app('superadmin');
    }

    if ($action === 'approve_loan') {
        if ($user['role'] !== 'superadmin') {
            http_response_code(403);
            exit('Forbidden');
        }

        $loanId = (int) ($_POST['id'] ?? 0);
        $status = $_POST['status'] === 'Rejected' ? 'Rejected' : 'Approved';
        if ($loanId > 0) {
            execute_sql('UPDATE loans SET status = ? WHERE id = ?', [$status, $loanId]);
            log_system($user, 'Reviewed loan', $status . ' loan #' . $loanId);
            flash('success', 'Loan ' . strtolower($status) . '.');
        }
        redirect_app('loans');
    }

    if ($action === 'delete') {
        $tableMap = [
            'member' => ['members', 'members'],
            'contribution' => ['contributions', 'contributions'],
            'loan' => ['loans', 'loans'],
            'meeting' => ['meetings', 'meetings'],
            'fine' => ['fines', 'meetings'],
            'item' => ['borrow_items', 'items'],
            'group' => ['groups', 'superadmin'],
        ];
        $type = $_POST['type'] ?? '';
        $id = (int) ($_POST['id'] ?? 0);
        if (isset($tableMap[$type]) && $id > 0) {
            if ($user['role'] === 'superadmin' && !in_array($type, ['group'], true)) {
                flash('error', 'Superadmin can view records here, but edits are handled by group admins.');
                redirect_app($tableMap[$type][1]);
            }
            if ($type !== 'group') {
                ensure_group_access($user, record_group_id($tableMap[$type][0], $id));
            } elseif ($user['role'] !== 'superadmin') {
                http_response_code(403);
                exit('Forbidden');
            }
            execute_sql('DELETE FROM ' . $tableMap[$type][0] . ' WHERE id = ?', [$id]);
            log_system($user, 'Deleted ' . $type, 'Deleted ' . $type . ' #' . $id);
            flash('success', 'Record deleted.');
            redirect_app($tableMap[$type][1]);
        }
    }

    $groupId = $user['role'] === 'superadmin'
        ? (int) ($_POST['group_id'] ?? 0)
        : (int) $user['group_id'];
    ensure_group_access($user, $groupId);

    if ($action === 'save_member') {
        if ($user['role'] === 'superadmin') {
            flash('error', 'Superadmin can view registered members only. Group admins add members.');
            redirect_app('members');
        }
        $id = (int) ($_POST['id'] ?? 0);
        $phone = trim($_POST['phone'] ?? '');
        $password = trim($_POST['member_password'] ?? '');
        if (!valid_phone($phone)) {
            flash('error', 'Phone number must be exactly 10 digits.');
            redirect_app('members');
        }
        if (!$id && strlen($password) < 6) {
            flash('error', 'Member password must be at least 6 characters.');
            redirect_app('members');
        }
        if (!$id && member_count_for_group($groupId) >= 100) {
            flash('error', 'This group already has the maximum 100 members.');
            redirect_app('members');
        }
        $params = [
            trim($_POST['name'] ?? ''),
            $phone,
            trim($_POST['national_id'] ?? ''),
            $_POST['status'] ?? 'Active',
            $_POST['joined'] ?? date('Y-m-d'),
        ];
        if ($id) {
            ensure_group_access($user, record_group_id('members', $id));
            $existing = fetch_one('SELECT * FROM members WHERE id = ?', [$id]);
            $password = $password !== '' ? $password : (string) ($existing['password_plain'] ?? '');
            execute_sql('UPDATE members SET name = ?, phone = ?, national_id = ?, status = ?, joined = ?, password_plain = ?, password_hash = ? WHERE id = ?', [...$params, $password, password_hash($password, PASSWORD_DEFAULT), $id]);
        } else {
            $username = generate_member_username($groupId);
            execute_sql('INSERT INTO members (group_id, name, phone, national_id, status, joined, username, password_plain, password_hash) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)', [$groupId, ...$params, $username, $password, password_hash($password, PASSWORD_DEFAULT)]);
        }
        log_system($user, $id ? 'Updated member' : 'Created member', trim($_POST['name'] ?? ''));
        flash('success', 'Member saved.');
        redirect_app('members');
    }

    if ($action === 'save_contribution') {
        if ($user['role'] === 'superadmin') {
            flash('error', 'Superadmin can view contribution records only. Group admins add contributions.');
            redirect_app('contributions');
        }
        $id = (int) ($_POST['id'] ?? 0);
        $memberId = (int) ($_POST['member_id'] ?? 0);
        $groupId = record_group_id('members', $memberId);
        ensure_group_access($user, $groupId);
        $params = [$memberId, trim($_POST['type'] ?? ''), (float) ($_POST['amount'] ?? 0), $_POST['paid_on'] ?? date('Y-m-d')];
        if ($id) {
            ensure_group_access($user, record_group_id('contributions', $id));
            execute_sql('UPDATE contributions SET member_id = ?, type = ?, amount = ?, paid_on = ? WHERE id = ?', [...$params, $id]);
        } else {
            execute_sql('INSERT INTO contributions (group_id, member_id, type, amount, paid_on) VALUES (?, ?, ?, ?, ?)', [$groupId, ...$params]);
        }
        log_system($user, $id ? 'Updated contribution' : 'Created contribution', trim($_POST['type'] ?? '') . ' for member #' . $memberId);
        flash('success', 'Contribution saved.');
        redirect_app('contributions');
    }

    if ($action === 'save_loan') {
        if ($user['role'] === 'superadmin') {
            flash('error', 'Superadmin can approve loans only. Group admins add and edit loans.');
            redirect_app('loans');
        }
        $id = (int) ($_POST['id'] ?? 0);
        $memberId = (int) ($_POST['member_id'] ?? 0);
        $groupId = record_group_id('members', $memberId);
        ensure_group_access($user, $groupId);
        $params = [
            $memberId,
            (float) ($_POST['principal'] ?? 0),
            (float) ($_POST['interest_rate'] ?? 0),
            (float) ($_POST['repaid'] ?? 0),
            $_POST['due_on'] ?? date('Y-m-d'),
        ];
        if ($id) {
            ensure_group_access($user, record_group_id('loans', $id));
            execute_sql('UPDATE loans SET member_id = ?, principal = ?, interest_rate = ?, repaid = ?, due_on = ? WHERE id = ?', [...$params, $id]);
        } else {
            execute_sql('INSERT INTO loans (group_id, member_id, principal, interest_rate, repaid, due_on, status) VALUES (?, ?, ?, ?, ?, ?, ?)', [$groupId, ...$params, 'Pending']);
        }
        log_system($user, $id ? 'Updated loan' : 'Created loan', 'Loan for member #' . $memberId);
        flash('success', 'Loan saved.');
        redirect_app('loans');
    }

    if ($action === 'save_meeting') {
        $id = (int) ($_POST['id'] ?? 0);
        if ($user['role'] === 'superadmin' && $id > 0) {
            flash('error', 'Superadmin can create group-admin meetings only.');
            redirect_app('meetings');
        }
        $params = [trim($_POST['title'] ?? ''), $_POST['meeting_on'] ?? date('Y-m-d'), trim($_POST['venue'] ?? ''), trim($_POST['agenda'] ?? '')];
        if ($id) {
            ensure_group_access($user, record_group_id('meetings', $id));
            execute_sql('UPDATE meetings SET title = ?, meeting_on = ?, venue = ?, agenda = ? WHERE id = ?', [...$params, $id]);
        } else {
            execute_sql('INSERT INTO meetings (group_id, title, meeting_on, venue, agenda) VALUES (?, ?, ?, ?, ?)', [$groupId, ...$params]);
        }
        log_system($user, $id ? 'Updated meeting' : 'Created meeting', trim($_POST['title'] ?? ''));
        flash('success', 'Meeting saved.');
        redirect_app('meetings');
    }

    if ($action === 'save_fine') {
        if ($user['role'] === 'superadmin') {
            flash('error', 'Superadmin can view member fines only. Group admins manage member records.');
            redirect_app('meetings');
        }
        $id = (int) ($_POST['id'] ?? 0);
        $memberId = (int) ($_POST['member_id'] ?? 0);
        $groupId = record_group_id('members', $memberId);
        ensure_group_access($user, $groupId);
        $params = [$memberId, trim($_POST['reason'] ?? ''), (float) ($_POST['amount'] ?? 0), $_POST['status'] ?? 'Unpaid'];
        if ($id) {
            ensure_group_access($user, record_group_id('fines', $id));
            execute_sql('UPDATE fines SET member_id = ?, reason = ?, amount = ?, status = ? WHERE id = ?', [...$params, $id]);
        } else {
            execute_sql('INSERT INTO fines (group_id, member_id, reason, amount, status) VALUES (?, ?, ?, ?, ?)', [$groupId, ...$params]);
        }
        log_system($user, $id ? 'Updated fine' : 'Created fine', trim($_POST['reason'] ?? '') . ' for member #' . $memberId);
        flash('success', 'Fine saved.');
        redirect_app('meetings');
    }

    if ($action === 'save_item') {
        if ($user['role'] === 'superadmin') {
            flash('error', 'Superadmin can view borrowed items only. Group admins add items.');
            redirect_app('items');
        }
        $id = (int) ($_POST['id'] ?? 0);
        $params = [
            trim($_POST['name'] ?? ''),
            (float) ($_POST['price'] ?? 0),
            trim($_POST['description'] ?? ''),
        ];
        if ($id) {
            ensure_group_access($user, record_group_id('borrow_items', $id));
            execute_sql('UPDATE borrow_items SET name = ?, price = ?, description = ? WHERE id = ?', [...$params, $id]);
        } else {
            execute_sql('INSERT INTO borrow_items (group_id, name, price, description) VALUES (?, ?, ?, ?)', [$groupId, ...$params]);
        }
        log_system($user, $id ? 'Updated item' : 'Created item', trim($_POST['name'] ?? ''));
        flash('success', 'Borrow item saved.');
        redirect_app('items');
    }
}

try {
    $maybeUser = current_user();
    $maybeMember = current_member();
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        handle_post($maybeUser, $maybeMember);
    }
} catch (Throwable $exception) {
    $databaseError = $exception->getMessage();
}

$page = $_GET['page'] ?? 'welcome';
$firstUser = empty($databaseError) ? is_first_user() : true;
$user = null;
$member = null;
if ($page === 'signup' && empty($databaseError)) {
    flash('error', 'Superadmin signup is disabled. Use the existing superadmin account.');
    header('Location: ?page=login');
    exit;
}
if (!in_array($page, ['welcome', 'login', 'signup'], true) && empty($databaseError)) {
    $user = current_user();
    $member = current_member();
    if (!$user && !$member) {
        header('Location: ?page=welcome');
        exit;
    }
}
if ($page === 'app' && !$user) {
    $user = current_user();
    $member = current_member();
}
?>
<!doctype html>
<html lang="en">
  <head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Otimong Savings</title>
    <link rel="stylesheet" href="styles.css">
  </head>
  <body>
    <?php if (!empty($databaseError)): ?>
      <main class="auth-page">
        <section class="auth-card">
          <p class="eyebrow">Data store setup</p>
          <h1>Otimong Savings could not open the JavaScript data file</h1>
          <p>Make sure the <strong>storage</strong> folder is writable, then refresh the page.</p>
          <p class="form-error"><?= e($databaseError) ?></p>
        </section>
      </main>
    <?php elseif ($page === 'welcome'): ?>
      <main class="welcome-page">
        <div class="rose-field" aria-hidden="true">
          <span></span><span></span><span></span><span></span><span></span>
        </div>
        <section class="welcome-copy">
          <img src="assets/otimong-mark.svg" alt="Otimong Savings">
          <p class="eyebrow">Secure chama platform</p>
          <h1>Welcome to Otimong Savings</h1>
          <p>Manage group admins, members, savings, loans, meetings, fines, and reports with each group protected from seeing another group's records.</p>
          <div class="button-row">
            <a class="primary-btn link-btn" href="?page=login">Sign in</a>
          </div>
        </section>
      </main>
    <?php elseif ($page === 'login' || $page === 'signup'): ?>
      <main class="auth-page">
        <section class="auth-card">
          <p class="eyebrow"><?= $page === 'login' ? 'Sign in' : 'First account' ?></p>
          <h1><?= $page === 'login' ? 'Access Otimong Savings' : 'Create the superadmin' ?></h1>
          <?php if (app_error()): ?><p class="form-error"><?= e(app_error()) ?></p><?php endif; ?>
          <form method="post" class="stack-form">
            <input type="hidden" name="action" value="<?= $page === 'login' ? 'login' : 'signup' ?>">
            <?php if ($page === 'signup'): ?>
              <label>Name<input name="name" required></label>
              <label>Phone<input name="phone" required></label>
            <?php endif; ?>
            <label><?= $page === 'login' ? 'Email or member username' : 'Email' ?><input name="<?= $page === 'login' ? 'identifier' : 'email' ?>" <?= $page === 'login' ? '' : 'type="email"' ?> required></label>
            <label>Password<input name="password" type="password" minlength="6" required></label>
            <button class="primary-btn"><?= $page === 'login' ? 'Sign in' : 'Create superadmin' ?></button>
          </form>
          <p class="muted">
            Superadmin signup is disabled. Group admins are created inside the superadmin dashboard.
          </p>
          <a class="text-link" href="?page=welcome">Back to welcome</a>
        </section>
      </main>
      <?php clear_flash(); ?>
    <?php else: ?>
      <?php
      if ($member && !$user):
        $tab = 'member_dashboard';
        $personContributions = fetch_all('SELECT * FROM contributions WHERE member_id = ? ORDER BY paid_on DESC', [(int) $member['id']]);
        $personLoans = fetch_all('SELECT *, (principal + (principal * interest_rate / 100) - repaid) AS balance FROM loans WHERE member_id = ? ORDER BY due_on', [(int) $member['id']]);
        $personApprovedLoans = array_filter($personLoans, fn($row) => ($row['status'] ?? 'Approved') === 'Approved');
        $personFines = fetch_all('SELECT * FROM fines WHERE member_id = ? ORDER BY created_at DESC', [(int) $member['id']]);
        $memberItems = fetch_all('SELECT * FROM borrow_items WHERE group_id = ? ORDER BY created_at DESC', [(int) $member['group_id']]);
        $memberSavings = array_sum(array_map(fn($r) => (float) $r['amount'], $personContributions));
        $memberLoanBalance = array_sum(array_map(fn($r) => max((float) $r['balance'], 0), $personApprovedLoans));
        $memberFines = array_sum(array_map(fn($r) => (float) $r['amount'], $personFines));
      ?>
      <div class="app-shell">
        <aside class="sidebar">
          <div class="brand">
            <img src="assets/otimong-mark.svg" alt="Otimong Savings">
            <div><strong>Otimong Savings</strong><span><?= e($member['group_name']) ?> member</span></div>
          </div>
          <nav class="nav-tabs" aria-label="Primary">
            <a class="active" href="?page=app&tab=member_dashboard">Dashboard</a>
          </nav>
          <form method="post"><input type="hidden" name="action" value="logout"><button class="secondary-btn full-btn">Logout</button></form>
        </aside>
        <main class="main">
          <header class="topbar">
            <div><p class="eyebrow">Member workspace</p><h1><?= e($member['name']) ?></h1></div>
          </header>
          <section class="metrics-grid">
            <article class="metric"><span>Member username</span><strong><?= e($member['username']) ?></strong><small><?= e($member['group_name']) ?></small></article>
            <article class="metric"><span>My savings</span><strong><?= money($memberSavings) ?></strong><small><?= count($personContributions) ?> payments</small></article>
            <article class="metric"><span>Loan balance</span><strong><?= money($memberLoanBalance) ?></strong><small><?= count($personApprovedLoans) ?> approved loans</small></article>
            <article class="metric"><span>Fines</span><strong><?= money($memberFines) ?></strong><small><?= count($personFines) ?> records</small></article>
          </section>
          <section class="dashboard-layout">
            <div class="panel">
              <h2>Items available to borrow</h2>
              <div class="activity-list">
                <?php if (!$memberItems): ?><div class="activity-item"><strong>No items yet</strong><span>Your group admin has not added borrow items.</span></div><?php endif; ?>
                <?php foreach ($memberItems as $item): ?>
                  <div class="activity-item"><strong><?= e($item['name']) ?> · <?= money($item['price']) ?></strong><span><?= e($item['description'] ?: 'Available from your group') ?></span></div>
                <?php endforeach; ?>
              </div>
            </div>
            <div class="panel">
              <h2>Recent contributions</h2>
              <div class="activity-list">
                <?php if (!$personContributions): ?><div class="activity-item"><strong>No contributions yet</strong><span>Payments recorded by your group admin appear here.</span></div><?php endif; ?>
                <?php foreach (array_slice($personContributions, 0, 6) as $payment): ?>
                  <div class="activity-item"><strong><?= money($payment['amount']) ?></strong><span><?= e($payment['type']) ?> · <?= e($payment['paid_on']) ?></span></div>
                <?php endforeach; ?>
              </div>
            </div>
          </section>
        </main>
      </div>
      <?php else: ?>
      <?php
        $tab = $_GET['tab'] ?? ($user['role'] === 'superadmin' ? 'superadmin' : 'dashboard');
        [$where, $params] = group_clause($user);
        $groups = fetch_all('SELECT * FROM groups ORDER BY name');
        $members = fetch_all('SELECT members.*, groups.name AS group_name FROM members JOIN groups ON groups.id = members.group_id' . $where . ' ORDER BY members.name', $params);
        $contributions = fetch_all('SELECT contributions.*, members.name AS member_name, groups.name AS group_name FROM contributions JOIN members ON members.id = contributions.member_id JOIN groups ON groups.id = contributions.group_id' . str_replace('group_id', 'contributions.group_id', $where) . ' ORDER BY paid_on DESC', $params);
        $loans = fetch_all('SELECT loans.*, members.name AS member_name, groups.name AS group_name, (principal + (principal * interest_rate / 100) - repaid) AS balance FROM loans JOIN members ON members.id = loans.member_id JOIN groups ON groups.id = loans.group_id' . str_replace('group_id', 'loans.group_id', $where) . ' ORDER BY due_on', $params);
        $meetings = fetch_all('SELECT meetings.*, groups.name AS group_name FROM meetings JOIN groups ON groups.id = meetings.group_id' . str_replace('group_id', 'meetings.group_id', $where) . ' ORDER BY meeting_on', $params);
        $fines = fetch_all('SELECT fines.*, members.name AS member_name, groups.name AS group_name FROM fines JOIN members ON members.id = fines.member_id JOIN groups ON groups.id = fines.group_id' . str_replace('group_id', 'fines.group_id', $where) . ' ORDER BY fines.created_at DESC', $params);
        $items = fetch_all('SELECT * FROM borrow_items' . $where . ' ORDER BY created_at DESC', $params);
        $systemLogs = $user['role'] === 'superadmin' ? fetch_all('SELECT * FROM system_logs ORDER BY created_at DESC') : [];
        $admins = fetch_all('SELECT users.*, groups.name AS group_name FROM users LEFT JOIN groups ON groups.id = users.group_id WHERE users.role = "group_admin" ORDER BY users.created_at DESC');
        $totalSavings = array_sum(array_map(fn($row) => (float) $row['amount'], $contributions));
        $groupSummaries = [];
        foreach ($groups as $group) {
            $groupContributions = array_filter($contributions, fn($row) => (int) $row['group_id'] === (int) $group['id']);
            $groupMembers = array_filter($members, fn($row) => (int) $row['group_id'] === (int) $group['id']);
            $groupSummaries[] = [
                'name' => $group['name'],
                'total' => array_sum(array_map(fn($row) => (float) $row['amount'], $groupContributions)),
                'count' => count($groupContributions),
                'members' => count($groupMembers),
            ];
        }
        $maxGroupSavings = max(array_map(fn($row) => (float) $row['total'], $groupSummaries) ?: [1]);
        $approvedLoans = array_filter($loans, fn($row) => ($row['status'] ?? 'Approved') === 'Approved');
        $pendingLoans = array_filter($loans, fn($row) => ($row['status'] ?? 'Approved') === 'Pending');
        $loanBalance = array_sum(array_map(fn($row) => max((float) $row['balance'], 0), $approvedLoans));
        $unpaidFines = array_sum(array_map(fn($row) => $row['status'] === 'Unpaid' ? (float) $row['amount'] : 0, $fines));
        $cash = $totalSavings + $unpaidFines - $loanBalance;
        $activeMembers = count(array_filter($members, fn($row) => $row['status'] === 'Active'));
        $selectedMemberId = isset($_GET['person']) ? (int) $_GET['person'] : ((int) ($members[0]['id'] ?? 0));
        $person = $selectedMemberId ? fetch_one('SELECT * FROM members WHERE id = ?', [$selectedMemberId]) : null;
        if ($person) ensure_group_access($user, (int) $person['group_id']);
        $personContributions = $person ? fetch_all('SELECT * FROM contributions WHERE member_id = ? ORDER BY paid_on DESC', [$selectedMemberId]) : [];
        $personLoans = $person ? fetch_all('SELECT *, (principal + (principal * interest_rate / 100) - repaid) AS balance FROM loans WHERE member_id = ? ORDER BY due_on', [$selectedMemberId]) : [];
        $personApprovedLoans = array_filter($personLoans, fn($row) => ($row['status'] ?? 'Approved') === 'Approved');
        $personFines = $person ? fetch_all('SELECT * FROM fines WHERE member_id = ? ORDER BY created_at DESC', [$selectedMemberId]) : [];
      ?>
      <div class="app-shell">
        <aside class="sidebar">
          <div class="brand">
            <img src="assets/otimong-mark.svg" alt="Otimong Savings">
            <div><strong>Otimong Savings</strong><span><?= e($user['role'] === 'superadmin' ? 'Superadmin' : $user['group_name']) ?></span></div>
          </div>
          <nav class="nav-tabs" aria-label="Primary">
            <?php if ($user['role'] === 'superadmin'): ?><a class="<?= $tab === 'superadmin' ? 'active' : '' ?>" href="?page=app&tab=superadmin">Superadmin</a><?php endif; ?>
            <a class="<?= $tab === 'dashboard' ? 'active' : '' ?>" href="?page=app&tab=dashboard">Dashboard</a>
            <a class="<?= $tab === 'members' ? 'active' : '' ?>" href="?page=app&tab=members">Members</a>
            <a class="<?= $tab === 'contributions' ? 'active' : '' ?>" href="?page=app&tab=contributions">Contributions</a>
            <a class="<?= $tab === 'items' ? 'active' : '' ?>" href="?page=app&tab=items">Items</a>
            <a class="<?= $tab === 'loans' ? 'active' : '' ?>" href="?page=app&tab=loans">Loans</a>
            <a class="<?= $tab === 'meetings' ? 'active' : '' ?>" href="?page=app&tab=meetings">Meetings</a>
            <a class="<?= $tab === 'reports' ? 'active' : '' ?>" href="?page=app&tab=reports">Reports</a>
          </nav>
          <form method="post"><input type="hidden" name="action" value="logout"><button class="secondary-btn full-btn">Logout</button></form>
        </aside>

        <main class="main">
          <header class="topbar">
            <div><p class="eyebrow">Role based workspace</p><h1><?= e($tab === 'superadmin' ? 'System control' : 'Group dashboard') ?></h1></div>
          </header>
          <?php if (app_success()): ?><p class="form-success"><?= e(app_success()) ?></p><?php endif; ?>
          <?php if (app_error()): ?><p class="form-error"><?= e(app_error()) ?></p><?php endif; ?>

          <?php if ($tab === 'superadmin' && $user['role'] === 'superadmin'): ?>
            <section class="split-layout no-margin">
              <div class="panel">
                <h2>Create group admin</h2>
                <form method="post" class="stack-form">
                  <input type="hidden" name="action" value="create_admin">
                  <label>Group name<input name="group_name" required></label>
                  <label>Location<input name="location" required></label>
                  <label>Admin name<input name="admin_name" required></label>
                  <label>Email<input name="email" type="email" required></label>
                  <label>Phone<input name="phone" pattern="\d{10}" minlength="10" maxlength="10" required></label>
                  <label>Password<input name="password" type="password" minlength="6" required></label>
                  <button class="primary-btn">Create group admin</button>
                </form>
              </div>
              <div class="panel">
                <h2>Group admins</h2>
                <div class="activity-list">
                  <?php foreach ($admins as $admin): ?>
                    <div class="activity-item"><strong><?= e($admin['name']) ?></strong><span><?= e($admin['group_name']) ?> · <?= e($admin['email']) ?></span></div>
                  <?php endforeach; ?>
                </div>
              </div>
            </section>
            <section class="split-layout">
              <div class="panel wide-panel">
                <h2>Edit or delete groups</h2>
                <?= table_groups($groups) ?>
              </div>
              <div class="panel">
                <h2>Registered members per group</h2>
                <div class="activity-list">
                  <?php foreach ($groupSummaries as $summary): ?>
                    <div class="activity-item"><strong><?= e($summary['name']) ?></strong><span><?= (int) $summary['members'] ?> of 100 members registered</span></div>
                  <?php endforeach; ?>
                </div>
              </div>
            </section>
            <section class="panel">
              <h2>Group contribution summary</h2>
              <div class="bars">
                <?php foreach ($groupSummaries as $summary): ?>
                  <?php $width = $maxGroupSavings > 0 ? max(3, ((float) $summary['total'] / $maxGroupSavings) * 100) : 3; ?>
                  <div class="bar-row"><span><?= e($summary['name']) ?></span><div class="bar-track"><div class="bar-fill" style="width: <?= e((string) $width) ?>%"></div></div><strong><?= money($summary['total']) ?></strong><small><?= (int) $summary['count'] ?> records</small></div>
                <?php endforeach; ?>
              </div>
            </section>
            <section class="split-layout">
              <div class="panel">
                <h2>Change my password</h2>
                <form method="post" class="stack-form">
                  <input type="hidden" name="action" value="change_password">
                  <label>Current password<input name="current_password" type="password" required></label>
                  <label>New password<input name="new_password" type="password" minlength="6" required></label>
                  <label>Confirm new password<input name="confirm_password" type="password" minlength="6" required></label>
                  <button class="primary-btn">Change password</button>
                </form>
              </div>
              <div class="panel">
                <h2>Loan approvals</h2>
                <div class="activity-list">
                  <?php if (!$pendingLoans): ?>
                    <div class="activity-item"><strong>No pending loans</strong><span>New group admin loan entries will appear here.</span></div>
                  <?php endif; ?>
                  <?php foreach ($pendingLoans as $loan): ?>
                    <div class="activity-item">
                      <strong><?= e($loan['member_name']) ?> · <?= money($loan['principal']) ?></strong>
                      <span><?= e($loan['group_name']) ?> · due <?= e($loan['due_on']) ?></span>
                      <div class="button-row">
                        <?= loan_approval_form((int) $loan['id'], 'Approved') ?>
                        <?= loan_approval_form((int) $loan['id'], 'Rejected') ?>
                      </div>
                    </div>
                  <?php endforeach; ?>
                </div>
              </div>
            </section>
            <section class="panel">
              <h2>System log</h2>
              <?= table_system_logs($systemLogs) ?>
            </section>
          <?php elseif ($tab === 'dashboard'): ?>
            <section class="metrics-grid">
              <article class="metric"><span>Members registered</span><strong><?= count($members) ?></strong><small><?= $activeMembers ?> active</small></article>
              <?php if ($user['role'] !== 'superadmin'): ?><article class="metric"><span>Total savings</span><strong><?= money($totalSavings) ?></strong><small><?= count($contributions) ?> records</small></article><?php endif; ?>
              <article class="metric"><span>Loan balance</span><strong><?= money($loanBalance) ?></strong><small><?= count($approvedLoans) ?> approved, <?= count($pendingLoans) ?> pending</small></article>
              <article class="metric"><span><?= $user['role'] === 'superadmin' ? 'Groups' : 'Cash available' ?></span><strong><?= $user['role'] === 'superadmin' ? count($groups) : money($cash) ?></strong><small><?= $user['role'] === 'superadmin' ? 'managed groups' : 'Includes unpaid fines' ?></small></article>
            </section>
            <section class="dashboard-layout">
              <div class="panel"><h2>Meetings</h2><div class="timeline"><?php foreach (array_slice($meetings, 0, 5) as $meeting): ?><div class="timeline-item"><strong><?= e($meeting['title']) ?></strong><span><?= e($meeting['meeting_on']) ?> · <?= e($meeting['venue']) ?></span></div><?php endforeach; ?></div></div>
              <div class="panel"><h2>Reports per person</h2><div class="activity-list"><?php foreach ($members as $member): ?><a class="activity-item" href="?page=app&tab=reports&person=<?= (int) $member['id'] ?>"><strong><?= e($member['name']) ?></strong><span><?= e($member['group_name']) ?> · view report</span></a><?php endforeach; ?></div></div>
            </section>
          <?php elseif ($tab === 'members'): ?>
            <section class="split-layout no-margin">
              <?php if ($user['role'] !== 'superadmin'): ?><div class="panel"><h2>Add member</h2><?= member_form($groups, $user, null) ?></div><?php endif; ?>
              <div class="panel wide-panel"><h2><?= $user['role'] === 'superadmin' ? 'Registered members by group' : 'Members registered' ?></h2><?= table_members($members, $groups, $user) ?></div>
            </section>
          <?php elseif ($tab === 'contributions'): ?>
            <section class="split-layout no-margin">
              <?php if ($user['role'] !== 'superadmin'): ?><div class="panel"><h2>Add contribution</h2><?= contribution_form($members, $user, null) ?></div><?php endif; ?>
              <div class="panel wide-panel"><h2>Contribution records</h2><?= table_contributions($contributions, $members, $user) ?></div>
            </section>
          <?php elseif ($tab === 'items'): ?>
            <section class="split-layout no-margin">
              <?php if ($user['role'] !== 'superadmin'): ?><div class="panel"><h2>Add item to be borrowed</h2><?= item_form($groups, $user, null) ?></div><?php endif; ?>
              <div class="panel wide-panel"><h2>Borrowed items</h2><?= table_items($items, $groups, $user) ?></div>
            </section>
          <?php elseif ($tab === 'loans'): ?>
            <section class="split-layout no-margin">
              <?php if ($user['role'] !== 'superadmin'): ?><div class="panel"><h2>Add loan</h2><?= loan_form($members, $user, null) ?></div><?php endif; ?>
              <div class="panel wide-panel"><h2>Loans</h2><?= table_loans($loans, $members, $user) ?></div>
            </section>
          <?php elseif ($tab === 'meetings'): ?>
            <section class="split-layout no-margin">
              <div class="panel"><h2><?= $user['role'] === 'superadmin' ? 'Create meeting for group admin' : 'Add meeting' ?></h2><?= meeting_form($groups, $user, null) ?><?php if ($user['role'] !== 'superadmin'): ?><h2 class="spaced">Add fine</h2><?= fine_form($members, $user, null) ?><?php endif; ?></div>
              <div class="panel wide-panel"><h2>Meetings</h2><?= table_meetings($meetings, $groups, $user) ?><h2 class="spaced">Fines</h2><?= table_fines($fines, $members, $user) ?></div>
            </section>
          <?php elseif ($tab === 'reports'): ?>
            <section class="section-head">
              <div><p class="eyebrow">Per person</p><h2><?= $person ? e($person['name']) : 'No member selected' ?></h2></div>
              <form method="get" class="inline-form">
                <input type="hidden" name="page" value="app"><input type="hidden" name="tab" value="reports">
                <select name="person" onchange="this.form.submit()"><?= member_options($members, $selectedMemberId) ?></select>
              </form>
            </section>
            <section class="report-grid">
              <article class="report-item"><span>Member savings</span><strong><?= money(array_sum(array_map(fn($r) => (float) $r['amount'], $personContributions))) ?></strong><small><?= count($personContributions) ?> payments</small></article>
              <article class="report-item"><span>Loan balance</span><strong><?= money(array_sum(array_map(fn($r) => max((float) $r['balance'], 0), $personApprovedLoans))) ?></strong><small><?= count($personApprovedLoans) ?> approved loans</small></article>
              <article class="report-item"><span>Fines</span><strong><?= money(array_sum(array_map(fn($r) => (float) $r['amount'], $personFines))) ?></strong><small><?= count($personFines) ?> records</small></article>
            </section>
          <?php endif; ?>
          <?php clear_flash(); ?>
        </main>
      </div>
      <?php endif; ?>
    <?php endif; ?>
  </body>
</html>
<?php
function group_select(array $groups, array $user, ?int $groupId = null): string
{
    if ($user['role'] !== 'superadmin') {
        return '<input type="hidden" name="group_id" value="' . (int) $user['group_id'] . '">';
    }
    $html = '<label>Group<select name="group_id" required>';
    foreach ($groups as $group) {
        $html .= '<option value="' . (int) $group['id'] . '"' . (((int) $group['id'] === $groupId) ? ' selected' : '') . '>' . e($group['name']) . '</option>';
    }
    return $html . '</select></label>';
}

function member_form(array $groups, array $user, ?array $row): string
{
    $password = (string) ($row['password_plain'] ?? '');
    $passwordRequired = $row ? '' : ' required';
    return '<form method="post" class="stack-form">
      <input type="hidden" name="action" value="save_member"><input type="hidden" name="id" value="' . (int) ($row['id'] ?? 0) . '">' .
      group_select($groups, $user, isset($row['group_id']) ? (int) $row['group_id'] : null) .
      '<label>Name<input name="name" value="' . e($row['name'] ?? '') . '" required></label>
      <label>Phone<input name="phone" value="' . e($row['phone'] ?? '') . '" pattern="\d{10}" minlength="10" maxlength="10" required></label>
      <label>National ID<input name="national_id" value="' . e($row['national_id'] ?? '') . '"></label>
      <label>Member username<input value="' . e($row['username'] ?? 'Generated automatically') . '" readonly></label>
      <label>Member password<input name="member_password" type="text" minlength="6" value="' . e($password) . '"' . $passwordRequired . '></label>
      <label>Status<select name="status"><option' . selected($row['status'] ?? 'Active', 'Active') . '>Active</option><option' . selected($row['status'] ?? '', 'Pending') . '>Pending</option><option' . selected($row['status'] ?? '', 'Paused') . '>Paused</option></select></label>
      <label>Joined<input type="date" name="joined" value="' . e($row['joined'] ?? date('Y-m-d')) . '" required></label>
      <button class="primary-btn">Save member</button></form>';
}

function contribution_form(array $members, array $user, ?array $row): string
{
    return '<form method="post" class="stack-form"><input type="hidden" name="action" value="save_contribution"><input type="hidden" name="id" value="' . (int) ($row['id'] ?? 0) . '"><input type="hidden" name="group_id" value="' . (int) ($row['group_id'] ?? $user['group_id'] ?? 0) . '">
      <label>Member<select name="member_id">' . member_options($members, isset($row['member_id']) ? (int) $row['member_id'] : null) . '</select></label>
      <label>Type<select name="type"><option' . selected($row['type'] ?? 'Monthly saving', 'Monthly saving') . '>Monthly saving</option><option' . selected($row['type'] ?? '', 'Registration') . '>Registration</option><option' . selected($row['type'] ?? '', 'Welfare') . '>Welfare</option><option' . selected($row['type'] ?? '', 'Loan repayment') . '>Loan repayment</option></select></label>
      <label>Amount<input type="number" name="amount" value="' . e((string) ($row['amount'] ?? '')) . '" required></label>
      <label>Date<input type="date" name="paid_on" value="' . e($row['paid_on'] ?? date('Y-m-d')) . '" required></label>
      <button class="primary-btn">Save contribution</button></form>';
}

function loan_form(array $members, array $user, ?array $row): string
{
    return '<form method="post" class="stack-form"><input type="hidden" name="action" value="save_loan"><input type="hidden" name="id" value="' . (int) ($row['id'] ?? 0) . '"><input type="hidden" name="group_id" value="' . (int) ($row['group_id'] ?? $user['group_id'] ?? 0) . '">
      <label>Borrower<select name="member_id">' . member_options($members, isset($row['member_id']) ? (int) $row['member_id'] : null) . '</select></label>
      <label>Principal<input type="number" name="principal" value="' . e((string) ($row['principal'] ?? '')) . '" required></label>
      <label>Interest %<input type="number" name="interest_rate" value="' . e((string) ($row['interest_rate'] ?? '10')) . '" required></label>
      <label>Repaid<input type="number" name="repaid" value="' . e((string) ($row['repaid'] ?? '0')) . '" required></label>
      <label>Due date<input type="date" name="due_on" value="' . e($row['due_on'] ?? date('Y-m-d')) . '" required></label>
      <button class="primary-btn">Save loan</button></form>';
}

function loan_approval_form(int $id, string $status): string
{
    $buttonClass = $status === 'Rejected' ? 'text-btn danger-btn' : 'secondary-btn';
    return '<form method="post" class="inline-form"><input type="hidden" name="action" value="approve_loan"><input type="hidden" name="id" value="' . $id . '"><input type="hidden" name="status" value="' . e($status) . '"><button class="' . $buttonClass . '">' . e($status) . '</button></form>';
}

function meeting_form(array $groups, array $user, ?array $row): string
{
    return '<form method="post" class="stack-form"><input type="hidden" name="action" value="save_meeting"><input type="hidden" name="id" value="' . (int) ($row['id'] ?? 0) . '">' .
      group_select($groups, $user, isset($row['group_id']) ? (int) $row['group_id'] : null) .
      '<label>Title<input name="title" value="' . e($row['title'] ?? '') . '" required></label>
      <label>Date<input type="date" name="meeting_on" value="' . e($row['meeting_on'] ?? date('Y-m-d')) . '" required></label>
      <label>Venue<input name="venue" value="' . e($row['venue'] ?? '') . '" required></label>
      <label>Agenda<textarea name="agenda" rows="3" required>' . e($row['agenda'] ?? '') . '</textarea></label>
      <button class="primary-btn">Save meeting</button></form>';
}

function fine_form(array $members, array $user, ?array $row): string
{
    return '<form method="post" class="stack-form"><input type="hidden" name="action" value="save_fine"><input type="hidden" name="id" value="' . (int) ($row['id'] ?? 0) . '"><input type="hidden" name="group_id" value="' . (int) ($row['group_id'] ?? $user['group_id'] ?? 0) . '">
      <label>Member<select name="member_id">' . member_options($members, isset($row['member_id']) ? (int) $row['member_id'] : null) . '</select></label>
      <label>Reason<input name="reason" value="' . e($row['reason'] ?? '') . '" required></label>
      <label>Amount<input type="number" name="amount" value="' . e((string) ($row['amount'] ?? '')) . '" required></label>
      <label>Status<select name="status"><option' . selected($row['status'] ?? 'Unpaid', 'Unpaid') . '>Unpaid</option><option' . selected($row['status'] ?? '', 'Paid') . '>Paid</option><option' . selected($row['status'] ?? '', 'Waived') . '>Waived</option></select></label>
      <button class="primary-btn">Save fine</button></form>';
}

function item_form(array $groups, array $user, ?array $row): string
{
    return '<form method="post" class="stack-form"><input type="hidden" name="action" value="save_item"><input type="hidden" name="id" value="' . (int) ($row['id'] ?? 0) . '">' .
      group_select($groups, $user, isset($row['group_id']) ? (int) $row['group_id'] : null) .
      '<label>Item name<input name="name" value="' . e($row['name'] ?? '') . '" required></label>
      <label>Price<input type="number" name="price" min="0" value="' . e((string) ($row['price'] ?? '')) . '" required></label>
      <label>Description<textarea name="description" rows="3">' . e($row['description'] ?? '') . '</textarea></label>
      <button class="primary-btn">Save item</button></form>';
}

function delete_form(string $type, int $id): string
{
    return '<form method="post" class="inline-form"><input type="hidden" name="action" value="delete"><input type="hidden" name="type" value="' . e($type) . '"><input type="hidden" name="id" value="' . $id . '"><button class="text-btn danger-btn">Delete</button></form>';
}

function group_form(array $row): string
{
    return '<form method="post" class="stack-form"><input type="hidden" name="action" value="save_group"><input type="hidden" name="id" value="' . (int) $row['id'] . '">
      <label>Group name<input name="name" value="' . e($row['name']) . '" required></label>
      <label>Location<input name="location" value="' . e($row['location']) . '" required></label>
      <button class="primary-btn">Save group</button></form>';
}

function table_groups(array $rows): string
{
    $html = '<div class="table-wrap"><table><thead><tr><th>Group</th><th>Location</th><th>Created</th><th>Action</th></tr></thead><tbody>';
    foreach ($rows as $row) {
        $html .= '<tr><td><strong>' . e($row['name']) . '</strong></td><td>' . e($row['location']) . '</td><td>' . e($row['created_at'] ?? '') . '</td><td><details><summary>Edit</summary>' . group_form($row) . '</details>' . delete_form('group', (int) $row['id']) . '</td></tr>';
    }
    return $html . '</tbody></table></div>';
}

function table_system_logs(array $rows): string
{
    $html = '<div class="table-wrap"><table><thead><tr><th>Time</th><th>Role</th><th>Action</th><th>Details</th></tr></thead><tbody>';
    foreach ($rows as $row) {
        $html .= '<tr><td>' . e($row['created_at'] ?? '') . '</td><td>' . e($row['role'] ?? '') . '</td><td><strong>' . e($row['action'] ?? '') . '</strong></td><td>' . e($row['details'] ?? '') . '</td></tr>';
    }
    return $html . '</tbody></table></div>';
}

function table_members(array $rows, array $groups, array $user): string
{
    $credentials = $user['role'] !== 'superadmin';
    $html = '<div class="table-wrap"><table><thead><tr><th>Name</th><th>Group</th><th>Phone</th>' . ($credentials ? '<th>Username</th><th>Password</th>' : '') . '<th>Status</th><th>Joined</th>' . ($credentials ? '<th>Action</th>' : '') . '</tr></thead><tbody>';
    foreach ($rows as $row) {
        $action = $credentials ? '<td><details><summary>Edit</summary>' . member_form($groups, $user, $row) . '</details>' . delete_form('member', (int) $row['id']) . '</td>' : '';
        $html .= '<tr><td><strong>' . e($row['name']) . '</strong></td><td>' . e($row['group_name']) . '</td><td>' . e($row['phone']) . '</td>' . ($credentials ? '<td>' . e($row['username'] ?? '') . '</td><td>' . e($row['password_plain'] ?? '') . '</td>' : '') . '<td><span class="status">' . e($row['status']) . '</span></td><td>' . e($row['joined']) . '</td>' . $action . '</tr>';
    }
    return $html . '</tbody></table></div>';
}

function table_contributions(array $rows, array $members, array $user): string
{
    $editable = $user['role'] !== 'superadmin';
    $html = '<div class="table-wrap"><table><thead><tr><th>Date</th><th>Member</th><th>Group</th><th>Type</th><th>Amount</th>' . ($editable ? '<th>Action</th>' : '') . '</tr></thead><tbody>';
    foreach ($rows as $row) {
        $action = $editable ? '<td><details><summary>Edit</summary>' . contribution_form($members, $user, $row) . '</details>' . delete_form('contribution', (int) $row['id']) . '</td>' : '';
        $html .= '<tr><td>' . e($row['paid_on']) . '</td><td>' . e($row['member_name']) . '</td><td>' . e($row['group_name']) . '</td><td>' . e($row['type']) . '</td><td>' . money($row['amount']) . '</td>' . $action . '</tr>';
    }
    return $html . '</tbody></table></div>';
}

function table_loans(array $rows, array $members, array $user): string
{
    $html = '<div class="table-wrap"><table><thead><tr><th>Borrower</th><th>Group</th><th>Principal</th><th>Interest</th><th>Repaid</th><th>Balance</th><th>Due</th><th>Status</th><th>Action</th></tr></thead><tbody>';
    foreach ($rows as $row) {
        $status = $row['status'] ?? 'Approved';
        $approval = $user['role'] === 'superadmin' && $status === 'Pending'
            ? loan_approval_form((int) $row['id'], 'Approved') . loan_approval_form((int) $row['id'], 'Rejected')
            : '';
        $groupAdminAction = $user['role'] !== 'superadmin'
            ? '<details><summary>Edit</summary>' . loan_form($members, $user, $row) . '</details>' . delete_form('loan', (int) $row['id'])
            : $approval;
        $html .= '<tr><td>' . e($row['member_name']) . '</td><td>' . e($row['group_name']) . '</td><td>' . money($row['principal']) . '</td><td>' . e((string) $row['interest_rate']) . '%</td><td>' . money($row['repaid']) . '</td><td>' . money($row['balance']) . '</td><td>' . e($row['due_on']) . '</td><td><span class="status ' . loan_status_class($status) . '">' . e($status) . '</span></td><td>' . ($groupAdminAction ?: '<span class="muted">View only</span>') . '</td></tr>';
    }
    return $html . '</tbody></table></div>';
}

function table_meetings(array $rows, array $groups, array $user): string
{
    $editable = $user['role'] !== 'superadmin';
    $html = '<div class="table-wrap"><table><thead><tr><th>Date</th><th>Title</th><th>Group</th><th>Venue</th>' . ($editable ? '<th>Action</th>' : '') . '</tr></thead><tbody>';
    foreach ($rows as $row) {
        $action = $editable ? '<td><details><summary>Edit</summary>' . meeting_form($groups, $user, $row) . '</details>' . delete_form('meeting', (int) $row['id']) . '</td>' : '';
        $html .= '<tr><td>' . e($row['meeting_on']) . '</td><td>' . e($row['title']) . '</td><td>' . e($row['group_name']) . '</td><td>' . e($row['venue']) . '</td>' . $action . '</tr>';
    }
    return $html . '</tbody></table></div>';
}

function table_fines(array $rows, array $members, array $user): string
{
    $editable = $user['role'] !== 'superadmin';
    $html = '<div class="table-wrap"><table><thead><tr><th>Member</th><th>Group</th><th>Reason</th><th>Amount</th><th>Status</th>' . ($editable ? '<th>Action</th>' : '') . '</tr></thead><tbody>';
    foreach ($rows as $row) {
        $action = $editable ? '<td><details><summary>Edit</summary>' . fine_form($members, $user, $row) . '</details>' . delete_form('fine', (int) $row['id']) . '</td>' : '';
        $html .= '<tr><td>' . e($row['member_name']) . '</td><td>' . e($row['group_name']) . '</td><td>' . e($row['reason']) . '</td><td>' . money($row['amount']) . '</td><td><span class="status">' . e($row['status']) . '</span></td>' . $action . '</tr>';
    }
    return $html . '</tbody></table></div>';
}

function table_items(array $rows, array $groups, array $user): string
{
    $editable = $user['role'] !== 'superadmin';
    $html = '<div class="table-wrap"><table><thead><tr><th>Item</th><th>Group</th><th>Price</th><th>Description</th>' . ($editable ? '<th>Action</th>' : '') . '</tr></thead><tbody>';
    foreach ($rows as $row) {
        $action = $editable ? '<td><details><summary>Edit</summary>' . item_form($groups, $user, $row) . '</details>' . delete_form('item', (int) $row['id']) . '</td>' : '';
        $html .= '<tr><td><strong>' . e($row['name']) . '</strong></td><td>' . e($row['group_name']) . '</td><td>' . money($row['price']) . '</td><td>' . e($row['description']) . '</td>' . $action . '</tr>';
    }
    return $html . '</tbody></table></div>';
}
