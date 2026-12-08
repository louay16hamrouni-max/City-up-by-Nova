<?php
declare(strict_types=1);

class HomeController extends Controller
{
    public function index(): void
    {
        $this->render('home', ['title' => 'CityUp | Explore Your City', 'currentPage' => 'home', 'businessItems' => (new Business())->all(true)]);
    }

    public function dashboard(): void
    {
        $db = Database::getConnexion();
        $stats = ['users' => 0, 'admins' => 0, 'moderators' => 0, 'blocked' => 0, 'new_week' => 0,
                  'reviews_pending' => 0, 'reviews_approved' => 0, 'targets' => 0];

        $row = $db->query(
            "SELECT COUNT(*) AS users,
                    COALESCE(SUM(role = 'admin'), 0) AS admins,
                    COALESCE(SUM(role = 'moderator'), 0) AS moderators,
                    COALESCE(SUM(status = 'blocked'), 0) AS blocked,
                    COALESCE(SUM(created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)), 0) AS new_week
             FROM users"
        )->fetch();
        foreach ($row as $k => $v) {
            $stats[$k] = (int) $v;
        }
        $row = $db->query(
            "SELECT COALESCE(SUM(status = 'pending'), 0) AS p, COALESCE(SUM(status = 'approved'), 0) AS a FROM reviews"
        )->fetch();
        $stats['reviews_pending'] = (int) $row['p'];
        $stats['reviews_approved'] = (int) $row['a'];
        $stats['targets'] = (int) $db->query('SELECT COUNT(*) FROM review_targets')->fetchColumn();

        $recentUsers = array_map([UserModel::class, 'fromArray'], $db->query('SELECT * FROM users ORDER BY id DESC LIMIT 5')->fetchAll());
        $recentActivity = hasRole('admin')
            ? $db->query('SELECT * FROM audit_log ORDER BY id DESC LIMIT 5')->fetchAll()
            : [];

        $me = AuthController::currentUser();
        $q = $db->prepare('SELECT password FROM users WHERE id = :id');
        $q->execute(['id' => $me['id']]);
        $defaultPassword = Installer::usesDefaultPassword((string) $me['email'], (string) $q->fetchColumn());

        $businessItems = (new Business())->all();
        $this->render('dashboard', compact('businessItems', 'stats', 'recentUsers', 'recentActivity', 'defaultPassword') + [
            'title' => 'CityUp | Dashboard', 'currentPage' => 'dashboard',
        ], true);
    }

    public function usersCount(): void
    {
        header('Content-Type: application/json; charset=utf-8');
        try {
            $count = (int) Database::getConnexion()->query('SELECT COUNT(*) FROM users')->fetchColumn();
            echo json_encode(['ok' => true, 'count' => $count]);
        } catch (PDOException $e) {
            http_response_code(503);
            echo json_encode(['ok' => false, 'count' => null]);
        }
    }
}
