<?php
declare(strict_types=1);

class HomeController extends Controller
{
    public function index(): void
    {
        // Load public events independently from the paginated Events screen. The
        // homepage must still show published events if the DB server timezone is
        // different from PHP's timezone or an event's end time is near midnight.
        $discoverEvents = [];
        try {
            $db = Database::getConnexion();
            $sql = "SELECT e.*,
                           COALESCE((SELECT COUNT(*) FROM activities a WHERE a.event_id=e.id AND a.status <> 'cancelled'),0) AS activity_count,
                           COALESCE((SELECT SUM(a.capacity) FROM activities a WHERE a.event_id=e.id AND a.status <> 'cancelled'),0) AS capacity,
                           (SELECT MIN(a.price) FROM activities a WHERE a.event_id=e.id AND a.status <> 'cancelled') AS min_price,
                           COALESCE((SELECT SUM(r.seats) FROM activity_reservations r JOIN activities a2 ON a2.id=r.activity_id WHERE a2.event_id=e.id AND r.status IN ('confirmed','checked_in')),0) AS booked
                    FROM events e
                    WHERE LOWER(TRIM(e.status)) = 'published'
                    ORDER BY CASE WHEN e.ends_at >= NOW() THEN 0 ELSE 1 END, e.starts_at ASC
                    LIMIT 6";
            $discoverEvents = array_map([EventModel::class, 'fromArray'], $db->query($sql)->fetchAll());
        } catch (Throwable $e) {
            error_log('[CityUp] Home events could not be loaded: ' . $e->getMessage());
        }
        $topReviews = $homeStats = $homeRoutes = [];
        try {
            $db = Database::getConnexion();
            $topReviews = $db->query("SELECT t.name, t.type, ROUND(AVG(r.rating),1) AS avg_rating, COUNT(*) AS n,
                       (SELECT r2.comment FROM reviews r2 WHERE r2.target_id=t.id AND r2.status='approved' ORDER BY r2.rating DESC, r2.id DESC LIMIT 1) AS quote
                FROM review_targets t JOIN reviews r ON r.target_id=t.id AND r.status='approved'
                GROUP BY t.id, t.name, t.type ORDER BY avg_rating DESC, n DESC LIMIT 3")->fetchAll();
            $homeStats = [
                'businesses' => (int) $db->query("SELECT COUNT(*) FROM businesses WHERE status='approved'")->fetchColumn(),
                'events' => (int) $db->query("SELECT COUNT(*) FROM events WHERE status='published' AND ends_at >= NOW()")->fetchColumn(),
                'routes' => (int) $db->query('SELECT COUNT(*) FROM transport_routes')->fetchColumn(),
                'reviews' => (int) $db->query("SELECT COUNT(*) FROM reviews WHERE status='approved'")->fetchColumn(),
            ];
            $homeRoutes = $db->query('SELECT origin, destination, duration_min, fare FROM transport_routes ORDER BY id LIMIT 3')->fetchAll();
        } catch (Throwable $e) {
            error_log('[CityUp] Home extras could not be loaded: ' . $e->getMessage());
        }
        $this->render('home', ['title' => 'CityUp | Explore Your City', 'currentPage' => 'home', 'businessItems' => (new Business())->all(true), 'discoverEvents' => $discoverEvents, 'topReviews' => $topReviews, 'homeStats' => $homeStats, 'homeRoutes' => $homeRoutes]);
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
        $dashboardEvents = $db->query("SELECT title, starts_at, venue, city, status FROM events WHERE ends_at >= NOW() ORDER BY starts_at ASC LIMIT 4")->fetchAll();
        $this->render('dashboard', compact('businessItems', 'stats', 'recentUsers', 'recentActivity', 'defaultPassword', 'dashboardEvents') + [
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
