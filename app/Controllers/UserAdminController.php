<?php
declare(strict_types=1);

class UserAdminController extends Controller
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnexion();
    }

    private function page(string $view, array $data = []): void
    {
        $this->render($view, $data + ['title' => 'CityUp | User management', 'currentPage' => 'users-admin'], true);
    }

    private function findUser(int $id): ?array
    {
        $q = $this->db->prepare('SELECT * FROM users WHERE id = :id LIMIT 1');
        $q->execute(['id' => $id]);
        return $q->fetch() ?: null;
    }

    private function otherActiveAdmins(int $excludeId): int
    {
        $q = $this->db->prepare("SELECT COUNT(*) FROM users WHERE role = 'admin' AND status = 'active' AND id <> :id");
        $q->execute(['id' => $excludeId]);
        return (int) $q->fetchColumn();
    }

    public function index(): void
    {
        $search = query('q');
        $role = query('role');
        $status = query('status');
        if (!in_array($role, ROLES, true)) {
            $role = '';
        }
        if (!in_array($status, ['active', 'blocked'], true)) {
            $status = '';
        }

        $where = [];
        $params = [];
        if ($search !== '') {
            $where[] = '(username LIKE :s1 OR email LIKE :s2)';
            $params['s1'] = $params['s2'] = '%' . $search . '%';
        }
        if ($role !== '') {
            $where[] = 'role = :role';
            $params['role'] = $role;
        }
        if ($status !== '') {
            $where[] = 'status = :status';
            $params['status'] = $status;
        }
        $clause = $where ? ' WHERE ' . implode(' AND ', $where) : '';

        $q = $this->db->prepare('SELECT COUNT(*) FROM users' . $clause);
        $q->execute($params);
        $pager = paginate((int) $q->fetchColumn(), positiveInt($_GET['p'] ?? 1) ?: 1);

        $q = $this->db->prepare('SELECT * FROM users' . $clause . ' ORDER BY id DESC LIMIT :limit OFFSET :offset');
        foreach ($params as $k => $v) {
            $q->bindValue(':' . $k, $v);
        }
        $q->bindValue(':limit', $pager['perPage'], PDO::PARAM_INT);
        $q->bindValue(':offset', $pager['offset'], PDO::PARAM_INT);
        $q->execute();
        $users = array_map([UserModel::class, 'fromArray'], $q->fetchAll());

        $this->page('user_admin', compact('users', 'pager', 'search', 'role', 'status'));
    }

    public function show(): void
    {
        $row = $this->findUser(positiveInt($_GET['id'] ?? null));
        if (!$row) {
            $this->notFound('User');
        }
        $user = UserModel::fromArray($row);

        $q = $this->db->prepare('SELECT * FROM user_preferences WHERE user_id = :id');
        $q->execute(['id' => $user->getId()]);
        $pref = $q->fetch() ?: null;

        $q = $this->db->prepare('SELECT COUNT(*) FROM favorites WHERE user_id = :id');
        $q->execute(['id' => $user->getId()]);
        $favoriteCount = (int) $q->fetchColumn();

        $q = $this->db->prepare(
            'SELECT r.*, u.username AS author_name, t.name AS target_name, t.type AS target_type
             FROM reviews r
             JOIN users u ON u.id = r.user_id
             JOIN review_targets t ON t.id = r.target_id
             WHERE r.user_id = :id ORDER BY r.created_at DESC LIMIT 20'
        );
        $q->execute(['id' => $user->getId()]);
        $reviews = array_map([ReviewModel::class, 'fromArray'], $q->fetchAll());

        $this->page('user_admin_show', compact('user', 'pref', 'favoriteCount', 'reviews'));
    }

    public function create(): void
    {
        $errors = [];
        $old = ['username' => '', 'email' => '', 'role' => 'user', 'status' => 'active'];

        if (isPost()) {
            verifyCsrf();
            $old = [
                'username' => post('username'), 'email' => post('email'),
                'role' => post('role', 'user'), 'status' => post('status', 'active'),
            ];
            $password = (string) ($_POST['password'] ?? '');
            $errors = Validator::collect(
                Validator::username($old['username']),
                Validator::email($old['email']),
                Validator::inList($old['role'], ROLES, 'role'),
                Validator::inList($old['status'], ['active', 'blocked'], 'status'),
                Validator::password($password),
                Validator::passwordConfirm($password, (string) ($_POST['password_confirm'] ?? ''))
            );
            if (!$errors && $this->usernameOrEmailTaken($old['username'], $old['email'], 0)) {
                $errors[] = 'This email or username is already taken.';
            }
            if (!$errors) {
                $q = $this->db->prepare(
                    'INSERT INTO users (username, email, password, role, status) VALUES (:u, :e, :p, :r, :s)'
                );
                $q->execute([
                    'u' => $old['username'], 'e' => $old['email'],
                    'p' => password_hash($password, PASSWORD_DEFAULT),
                    'r' => $old['role'], 's' => $old['status'],
                ]);
                $id = (int) $this->db->lastInsertId();
                Audit::log('user_create', 'user', $id, "Created {$old['username']} ({$old['role']})");
                flash('success', 'User "' . $old['username'] . '" created.');
                redirectTo('user-show', ['id' => $id]);
            }
        }
        $this->page('user_admin_form', ['mode' => 'create', 'errors' => $errors, 'old' => $old, 'editedId' => 0, 'isSelf' => false]);
    }

    private function usernameOrEmailTaken(string $username, string $email, int $exceptId): bool
    {
        $q = $this->db->prepare('SELECT id FROM users WHERE (username = :u OR email = :e) AND id <> :id LIMIT 1');
        $q->execute(['u' => $username, 'e' => $email, 'id' => $exceptId]);
        return (bool) $q->fetch();
    }

    public function edit(): void
    {
        $id = positiveInt($_GET['id'] ?? $_POST['id'] ?? null);
        $row = $this->findUser($id);
        if (!$row) {
            $this->notFound('User');
        }
        $isSelf = $id === (int) $_SESSION['user_id'];
        $errors = [];
        $old = [
            'username' => $row['username'], 'email' => $row['email'],
            'role' => $row['role'], 'status' => $row['status'],
        ];

        if (isPost()) {
            verifyCsrf();
            $old = [
                'username' => post('username'), 'email' => post('email'),
                'role' => post('role', $row['role']), 'status' => post('status', $row['status']),
            ];
            $password = (string) ($_POST['password'] ?? '');

            $errors = Validator::collect(
                Validator::username($old['username']),
                Validator::email($old['email']),
                Validator::inList($old['role'], ROLES, 'role'),
                Validator::inList($old['status'], ['active', 'blocked'], 'status'),
                $password !== '' ? Validator::password($password) : null,
                $password !== '' ? Validator::passwordConfirm($password, (string) ($_POST['password_confirm'] ?? '')) : null
            );
            if (!$errors && $this->usernameOrEmailTaken($old['username'], $old['email'], $id)) {
                $errors[] = 'This email or username is already taken.';
            }
            if (!$errors) {
                $errors = $this->protectAdmins($row, $old['role'], $old['status'], $isSelf);
            }

            if (!$errors) {
                $sql = 'UPDATE users SET username = :u, email = :e, role = :r, status = :s'
                     . ($password !== '' ? ', password = :p' : '') . ' WHERE id = :id';
                $params = ['u' => $old['username'], 'e' => $old['email'], 'r' => $old['role'], 's' => $old['status'], 'id' => $id];
                if ($password !== '') {
                    $params['p'] = password_hash($password, PASSWORD_DEFAULT);
                }
                $this->db->prepare($sql)->execute($params);

                $changes = [];
                foreach (['username', 'email', 'role', 'status'] as $field) {
                    if ($row[$field] !== $old[$field]) {
                        $changes[] = "$field: {$row[$field]} → {$old[$field]}";
                    }
                }
                if ($password !== '') {
                    $changes[] = 'password reset';
                }
                Audit::log('user_update', 'user', $id, $changes ? implode('; ', $changes) : 'No change');
                if ($isSelf) {
                    $_SESSION['username'] = $old['username'];
                }
                flash('success', 'User "' . $old['username'] . '" updated.');
                redirectTo('user-show', ['id' => $id]);
            }
        }
        $this->page('user_admin_form', ['mode' => 'edit', 'errors' => $errors, 'old' => $old, 'editedId' => $id, 'isSelf' => $isSelf]);
    }

    private function protectAdmins(array $row, string $newRole, string $newStatus, bool $isSelf): array
    {
        $errors = [];
        $losesAdmin = $row['role'] === 'admin' && $row['status'] === 'active'
            && ($newRole !== 'admin' || $newStatus !== 'active');

        if ($isSelf && ($newRole !== $row['role'] || $newStatus !== 'active')) {
            $errors[] = 'You cannot change your own role or block your own account.';
        } elseif ($losesAdmin && $this->otherActiveAdmins((int) $row['id']) === 0) {
            $errors[] = 'This is the last active administrator: it cannot be demoted or blocked.';
        }
        return $errors;
    }

    public function toggleStatus(): void
    {
        verifyCsrf();
        $id = positiveInt($_POST['id'] ?? null);
        $row = $this->findUser($id);
        if (!$row) {
            $this->notFound('User');
        }
        $newStatus = $row['status'] === 'active' ? 'blocked' : 'active';
        $errors = $this->protectAdmins($row, $row['role'], $newStatus, $id === (int) $_SESSION['user_id']);

        if ($errors) {
            flash('error', $errors[0]);
        } else {
            $this->db->prepare('UPDATE users SET status = :s WHERE id = :id')->execute(['s' => $newStatus, 'id' => $id]);
            Audit::log($newStatus === 'blocked' ? 'user_block' : 'user_unblock', 'user', $id, $row['username']);
            flash('success', 'User "' . $row['username'] . '" is now ' . $newStatus . '.');
        }
        redirectTo('users-admin');
    }

    public function delete(): void
    {
        verifyCsrf();
        $id = positiveInt($_POST['id'] ?? null);
        $row = $this->findUser($id);
        if (!$row) {
            $this->notFound('User');
        }

        if ($id === (int) $_SESSION['user_id']) {
            flash('error', 'You cannot delete your own account from the back office (use your profile page).');
        } elseif ($row['role'] === 'admin' && $row['status'] === 'active' && $this->otherActiveAdmins($id) === 0) {
            flash('error', 'This is the last active administrator: it cannot be deleted.');
        } else {
            $this->db->prepare('DELETE FROM users WHERE id = :id')->execute(['id' => $id]);
            Audit::log('user_delete', 'user', $id, 'Deleted ' . $row['username'] . ' (' . $row['role'] . ')');
            flash('success', 'User "' . $row['username'] . '" and all related data were deleted.');
        }
        redirectTo('users-admin');
    }

    public function audit(): void
    {
        $total = (int) $this->db->query('SELECT COUNT(*) FROM audit_log')->fetchColumn();
        $pager = paginate($total, positiveInt($_GET['p'] ?? 1) ?: 1, 20);

        $q = $this->db->prepare('SELECT * FROM audit_log ORDER BY id DESC LIMIT :limit OFFSET :offset');
        $q->bindValue(':limit', $pager['perPage'], PDO::PARAM_INT);
        $q->bindValue(':offset', $pager['offset'], PDO::PARAM_INT);
        $q->execute();
        $entries = $q->fetchAll();

        $this->page('audit_log', compact('entries', 'pager') + ['currentPage' => 'audit-log']);
    }
}
