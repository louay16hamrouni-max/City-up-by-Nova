<?php
declare(strict_types=1);

final class EventStatsService
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnexion();
    }

    public function overview(): array
    {
        $o = $this->db->query(
            "SELECT (SELECT COUNT(*) FROM events) AS events,
                    (SELECT COUNT(*) FROM events WHERE status='published' AND ends_at >= NOW()) AS upcoming,
                    (SELECT COUNT(*) FROM activities WHERE status <> 'cancelled') AS activities,
                    (SELECT COALESCE(SUM(seats),0) FROM activity_reservations WHERE status IN ('confirmed','checked_in')) AS seats,
                    (SELECT COALESCE(SUM(total_price),0) FROM activity_reservations WHERE status IN ('confirmed','checked_in')) AS revenue,
                    (SELECT COUNT(*) FROM activity_reservations WHERE status='waitlisted') AS waiting,
                    (SELECT COUNT(*) FROM activity_reservations) AS total_res,
                    (SELECT COUNT(*) FROM activity_reservations WHERE status='cancelled') AS cancelled,
                    (SELECT COUNT(*) FROM activity_reservations WHERE status='no_show') AS no_show,
                    (SELECT COUNT(*) FROM activity_reservations WHERE status='checked_in') AS checked_in,
                    (SELECT COALESCE(SUM(capacity),0) FROM activities WHERE status <> 'cancelled') AS capacity"
        )->fetch();
        $o['fill'] = (int) $o['capacity'] > 0 ? (int) round($o['seats'] * 100 / $o['capacity']) : 0;
        $o['cancel_rate'] = (int) $o['total_res'] > 0 ? (int) round($o['cancelled'] * 100 / $o['total_res']) : 0;
        return $o;
    }

    public function topEvents(): array
    {
        return $this->db->query(
            "SELECT e.id, e.title, e.category, COALESCE(SUM(r.seats),0) AS seats, COALESCE(SUM(r.total_price),0) AS revenue
             FROM events e LEFT JOIN activities a ON a.event_id=e.id
             LEFT JOIN activity_reservations r ON r.activity_id=a.id AND r.status IN ('confirmed','checked_in')
             GROUP BY e.id, e.title, e.category ORDER BY seats DESC, e.title LIMIT 5"
        )->fetchAll();
    }

    public function almostFull(): array
    {
        return $this->db->query(
            "SELECT a.id, a.title, e.title AS event_title, a.capacity,
                    COALESCE(SUM(r.seats),0) AS booked,
                    (SELECT COUNT(*) FROM activity_reservations w WHERE w.activity_id=a.id AND w.status='waitlisted') AS waiting
             FROM activities a JOIN events e ON e.id=a.event_id
             LEFT JOIN activity_reservations r ON r.activity_id=a.id AND r.status IN ('confirmed','checked_in')
             WHERE a.status='open' AND a.starts_at > NOW()
             GROUP BY a.id, a.title, e.title, a.capacity HAVING COALESCE(SUM(r.seats),0) >= a.capacity * 0.7
             ORDER BY COALESCE(SUM(r.seats),0) / a.capacity DESC LIMIT 6"
        )->fetchAll();
    }

    public function byCategory(): array
    {
        return $this->db->query(
            "SELECT e.category, COALESCE(SUM(r.seats),0) AS seats
             FROM events e LEFT JOIN activities a ON a.event_id=e.id
             LEFT JOIN activity_reservations r ON r.activity_id=a.id AND r.status IN ('confirmed','checked_in')
             GROUP BY e.category ORDER BY seats DESC"
        )->fetchAll();
    }

    public function trend(int $days = 14): array
    {
        $q = $this->db->prepare("SELECT DATE(created_at) AS d, COUNT(*) AS n FROM activity_reservations WHERE created_at >= :s GROUP BY DATE(created_at)");
        $q->execute(['s' => date('Y-m-d 00:00:00', strtotime('-' . ($days - 1) . ' days'))]);
        $map = $q->fetchAll(PDO::FETCH_KEY_PAIR);
        $out = [];
        for ($i = $days - 1; $i >= 0; $i--) {
            $d = date('Y-m-d', strtotime("-$i days"));
            $out[] = ['d' => $d, 'n' => (int) ($map[$d] ?? 0)];
        }
        return $out;
    }
}
