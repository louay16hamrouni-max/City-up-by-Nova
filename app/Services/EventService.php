<?php
declare(strict_types=1);

/** Events + activities: queries, validation, CRUD, cover upload, favourites, demo data. */
final class EventService
{
    public const PER_PAGE = 9;
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnexion();
    }

    private const EVENT_AGG =
        "SELECT e.*, COALESCE(a.activity_count,0) AS activity_count, COALESCE(a.capacity,0) AS capacity,
                a.min_price, COALESCE(b.booked,0) AS booked
         FROM events e
         LEFT JOIN (SELECT event_id, COUNT(*) AS activity_count, SUM(capacity) AS capacity, MIN(price) AS min_price
                    FROM activities WHERE status <> 'cancelled' GROUP BY event_id) a ON a.event_id = e.id
         LEFT JOIN (SELECT ac.event_id, SUM(r.seats) AS booked FROM activity_reservations r
                    JOIN activities ac ON ac.id = r.activity_id
                    WHERE r.status IN ('confirmed','checked_in') GROUP BY ac.event_id) b ON b.event_id = e.id";

    // ---------- Front office listing ----------
    public function search(array $f, int $userId, int $page): array
    {
        $where = ["e.status = 'published'"];
        $p = [];
        if ($f['q'] !== '') {
            $where[] = likeAny($p, ['e.title', 'e.description', 'e.venue', 'e.city', 'e.address'], $f['q']);
        }
        if ($f['category'] !== '') { $where[] = 'e.category = :cat'; $p['cat'] = $f['category']; }
        $now = date('Y-m-d H:i:s');
        switch ($f['when']) {
            case 'week':  $where[] = 'e.ends_at >= :n1 AND e.starts_at <= :n2'; $p['n1'] = $now; $p['n2'] = date('Y-m-d 23:59:59', strtotime('+7 days')); break;
            case 'month': $where[] = 'e.ends_at >= :n1 AND e.starts_at <= :n2'; $p['n1'] = $now; $p['n2'] = date('Y-m-d 23:59:59', strtotime('+30 days')); break;
            case 'past':  $where[] = 'e.ends_at < :n1'; $p['n1'] = $now; break;
            default:      $where[] = 'e.ends_at >= :n1'; $p['n1'] = $now;
        }
        if ($f['free'])  { $where[] = 'a.min_price = 0'; }
        if ($f['saved'] && $userId) { $where[] = 'EXISTS (SELECT 1 FROM event_saves s WHERE s.event_id = e.id AND s.user_id = :su)'; $p['su'] = $userId; }
        $order = ['soon' => 'e.featured DESC, e.starts_at ASC', 'popular' => 'booked DESC, e.starts_at ASC', 'cheap' => 'COALESCE(a.min_price, 0) ASC, e.starts_at ASC', 'new' => 'e.created_at DESC'][$f['sort']];
        if ($f['when'] === 'past') { $order = 'e.starts_at DESC'; }

        $base = self::EVENT_AGG . ' WHERE ' . implode(' AND ', $where);
        $cnt = $this->db->prepare('SELECT COUNT(*) FROM (' . $base . ') t');
        $cnt->execute($p);
        $pager = paginate((int) $cnt->fetchColumn(), $page, self::PER_PAGE);
        $q = $this->db->prepare($base . ' ORDER BY ' . $order . ' LIMIT :l OFFSET :o');
        foreach ($p as $k => $v) { $q->bindValue(':' . $k, $v); }
        $q->bindValue(':l', $pager['perPage'], PDO::PARAM_INT);
        $q->bindValue(':o', $pager['offset'], PDO::PARAM_INT);
        $q->execute();
        $events = array_map([EventModel::class, 'fromArray'], $q->fetchAll());
        $this->markSaved($events, $userId);
        return [$events, $pager];
    }

    private function markSaved(array $events, int $userId): void
    {
        if (!$userId || !$events) { return; }
        $q = $this->db->prepare('SELECT event_id FROM event_saves WHERE user_id = :u');
        $q->execute(['u' => $userId]);
        $ids = array_map('intval', $q->fetchAll(PDO::FETCH_COLUMN));
        foreach ($events as $e) { $e->setSaved(in_array($e->getId(), $ids, true)); }
    }

    public function featured(int $userId): array
    {
        $q = $this->db->prepare(self::EVENT_AGG . " WHERE e.status='published' AND e.featured=1 AND e.ends_at >= :n ORDER BY e.starts_at LIMIT 3");
        $q->execute(['n' => date('Y-m-d H:i:s')]);
        $e = array_map([EventModel::class, 'fromArray'], $q->fetchAll());
        $this->markSaved($e, $userId);
        return $e;
    }

    public function upcomingTeaser(int $limit = 3): array
    {
        $q = $this->db->prepare(self::EVENT_AGG . " WHERE e.status='published' AND e.ends_at >= :n ORDER BY e.starts_at LIMIT " . (int) $limit);
        $q->execute(['n' => date('Y-m-d H:i:s')]);
        return array_map([EventModel::class, 'fromArray'], $q->fetchAll());
    }

    public function find(int $id): ?EventModel
    {
        $q = $this->db->prepare(self::EVENT_AGG . ' WHERE e.id = :id');
        $q->execute(['id' => $id]);
        $r = $q->fetch();
        return $r ? EventModel::fromArray($r) : null;
    }

    public function related(EventModel $e): array
    {
        $q = $this->db->prepare(self::EVENT_AGG . " WHERE e.status='published' AND e.id <> :id AND e.ends_at >= :n AND (e.category = :c1 OR e.city = :city) ORDER BY (e.category = :c2) DESC, e.starts_at LIMIT 3");
        $q->execute(['id' => $e->getId(), 'n' => date('Y-m-d H:i:s'), 'c1' => $e->getCategory(), 'c2' => $e->getCategory(), 'city' => $e->getCity()]);
        return array_map([EventModel::class, 'fromArray'], $q->fetchAll());
    }

    public function cities(): array
    {
        return $this->db->query("SELECT DISTINCT city FROM events ORDER BY city")->fetchAll(PDO::FETCH_COLUMN);
    }

    public function categoryCounts(): array
    {
        $q = $this->db->prepare("SELECT category, COUNT(*) FROM events WHERE status='published' AND ends_at >= :n GROUP BY category");
        $q->execute(['n' => date('Y-m-d H:i:s')]);
        return $q->fetchAll(PDO::FETCH_KEY_PAIR);
    }

    // ---------- Public activity catalogue ----------
    public function publicActivities(int $userId = 0, string $search = ''): array
    {
        $where = ["e.status = 'published'", "a.status = 'open'", 'a.starts_at > :now'];
        $params = ['now' => date('Y-m-d H:i:s'), 'uid1' => $userId, 'uid2' => $userId];
        if ($search !== '') {
            $where[] = '(a.title LIKE :q1 OR a.description LIKE :q2 OR e.title LIKE :q3 OR e.venue LIKE :q4 OR e.city LIKE :q5 OR e.address LIKE :q6)';
            $like = '%' . $search . '%';
            foreach (['q1','q2','q3','q4','q5','q6'] as $key) { $params[$key] = $like; }
        }
        $sql = "SELECT a.*, e.title AS event_title, e.venue, e.city,
                       COALESCE((SELECT SUM(r.seats) FROM activity_reservations r WHERE r.activity_id=a.id AND r.status IN ('confirmed','checked_in')),0) AS booked,
                       COALESCE((SELECT COUNT(*) FROM activity_reservations r WHERE r.activity_id=a.id AND r.status='waitlisted'),0) AS waiting,
                       (SELECT r.id FROM activity_reservations r WHERE r.activity_id=a.id AND r.user_id=:uid1 AND r.status IN ('confirmed','waitlisted','checked_in') ORDER BY r.id DESC LIMIT 1) AS my_id,
                       (SELECT r.status FROM activity_reservations r WHERE r.activity_id=a.id AND r.user_id=:uid2 AND r.status IN ('confirmed','waitlisted','checked_in') ORDER BY r.id DESC LIMIT 1) AS my_status
                FROM activities a JOIN events e ON e.id=a.event_id
                WHERE " . implode(' AND ', $where) . " ORDER BY a.starts_at ASC LIMIT 100";
        $q = $this->db->prepare($sql);
        $q->execute($params);
        return $q->fetchAll();
    }

    // ---------- Activities ----------
    public function activitiesFor(int $eventId, int $userId = 0): array
    {
        $q = $this->db->prepare(
            "SELECT a.*, e.title AS event_title,
                    COALESCE((SELECT SUM(r.seats) FROM activity_reservations r WHERE r.activity_id=a.id AND r.status IN ('confirmed','checked_in')),0) AS booked,
                    COALESCE((SELECT COUNT(*) FROM activity_reservations r WHERE r.activity_id=a.id AND r.status='waitlisted'),0) AS waiting,
                    (SELECT r.id FROM activity_reservations r WHERE r.activity_id=a.id AND r.user_id=:u AND r.status IN ('confirmed','waitlisted','checked_in') LIMIT 1) AS my_id,
                    (SELECT r.status FROM activity_reservations r WHERE r.activity_id=a.id AND r.user_id=:u2 AND r.status IN ('confirmed','waitlisted','checked_in') LIMIT 1) AS my_status
             FROM activities a JOIN events e ON e.id = a.event_id
             WHERE a.event_id = :e ORDER BY a.starts_at"
        );
        $q->execute(['u' => $userId, 'u2' => $userId, 'e' => $eventId]);
        return array_map([ActivityModel::class, 'fromArray'], $q->fetchAll());
    }

    public function findActivity(int $id): ?ActivityModel
    {
        $q = $this->db->prepare(
            "SELECT a.*, e.title AS event_title,
                    COALESCE((SELECT SUM(r.seats) FROM activity_reservations r WHERE r.activity_id=a.id AND r.status IN ('confirmed','checked_in')),0) AS booked,
                    COALESCE((SELECT COUNT(*) FROM activity_reservations r WHERE r.activity_id=a.id AND r.status='waitlisted'),0) AS waiting
             FROM activities a JOIN events e ON e.id=a.event_id WHERE a.id=:id"
        );
        $q->execute(['id' => $id]);
        $r = $q->fetch();
        return $r ? ActivityModel::fromArray($r) : null;
    }

    public function allActivities(int $eventId, string $status, string $search, int $page): array
    {
        $where = ['1=1']; $p = [];
        if ($eventId) { $where[] = 'a.event_id = :e'; $p['e'] = $eventId; }
        if (in_array($status, ActivityModel::STATUSES, true)) { $where[] = 'a.status = :s'; $p['s'] = $status; }
        if ($search !== '') { $where[] = likeAny($p, ['a.title', 'e.title'], $search); }
        $from = ' FROM activities a JOIN events e ON e.id=a.event_id WHERE ' . implode(' AND ', $where);
        $c = $this->db->prepare('SELECT COUNT(*)' . $from); $c->execute($p);
        $pager = paginate((int) $c->fetchColumn(), $page, 10);
        $q = $this->db->prepare(
            "SELECT a.*, e.title AS event_title,
                    COALESCE((SELECT SUM(r.seats) FROM activity_reservations r WHERE r.activity_id=a.id AND r.status IN ('confirmed','checked_in')),0) AS booked,
                    COALESCE((SELECT COUNT(*) FROM activity_reservations r WHERE r.activity_id=a.id AND r.status='waitlisted'),0) AS waiting" . $from . ' ORDER BY a.starts_at DESC LIMIT :l OFFSET :o'
        );
        foreach ($p as $k => $v) { $q->bindValue(':' . $k, $v); }
        $q->bindValue(':l', $pager['perPage'], PDO::PARAM_INT);
        $q->bindValue(':o', $pager['offset'], PDO::PARAM_INT);
        $q->execute();
        return [array_map([ActivityModel::class, 'fromArray'], $q->fetchAll()), $pager];
    }

    public function eventOptions(): array
    {
        return $this->db->query("SELECT id, title, starts_at, ends_at, status FROM events ORDER BY starts_at DESC")->fetchAll();
    }

    // ---------- Validation (server side) ----------
    private static function parseDt(string $v): ?string
    {
        $v = str_replace('T', ' ', trim($v));
        $d = DateTime::createFromFormat('Y-m-d H:i', substr($v, 0, 16));
        return ($d && $d->format('Y-m-d H:i') === substr($v, 0, 16)) ? $d->format('Y-m-d H:i:00') : null;
    }

    public function validateEvent(array $in, bool $isNew): array
    {
        $e = [];
        $c = [
            'title' => trim((string) ($in['title'] ?? '')), 'category' => (string) ($in['category'] ?? ''),
            'description' => trim((string) ($in['description'] ?? '')), 'venue' => trim((string) ($in['venue'] ?? '')),
            'city' => trim((string) ($in['city'] ?? '')), 'address' => trim((string) ($in['address'] ?? '')),
            'latitude' => trim((string) ($in['latitude'] ?? '')), 'longitude' => trim((string) ($in['longitude'] ?? '')),
            'status' => (string) ($in['status'] ?? 'published'),
            'featured' => !empty($in['featured']) ? 1 : 0,
        ];
        foreach ([Validator::text($c['title'], 'Title', 3, 120), Validator::text($c['description'], 'Description', 20, 2000), Validator::text($c['venue'], 'Venue', 2, 120), Validator::text($c['city'], 'City', 2, 80), Validator::text($c['address'], 'Full address', 5, 255)] as $err) {
            if ($err) { $e[] = $err; }
        }
        $latEmpty = $c['latitude'] === ''; $lonEmpty = $c['longitude'] === '';
        if ($latEmpty !== $lonEmpty) { $e[] = 'Enter both latitude and longitude, or leave both empty.'; }
        if (!$latEmpty && (!is_numeric($c['latitude']) || !is_numeric($c['longitude']) || abs((float) $c['latitude']) > 90 || abs((float) $c['longitude']) > 180)) {
            $e[] = 'Coordinates are invalid. Latitude must be between -90 and 90 and longitude between -180 and 180.';
        }
        $c['latitude'] = $latEmpty ? null : (float) $c['latitude'];
        $c['longitude'] = $lonEmpty ? null : (float) $c['longitude'];
        if (!isset(EventModel::CATEGORIES[$c['category']])) { $e[] = 'Please choose a valid category.'; }
        if (!in_array($c['status'], EventModel::STATUSES, true)) { $e[] = 'Invalid status.'; }
        $s = self::parseDt((string) ($in['starts_at'] ?? ''));
        $en = self::parseDt((string) ($in['ends_at'] ?? ''));
        if (!$s) { $e[] = 'Start date and time are required (valid format).'; }
        if (!$en) { $e[] = 'End date and time are required (valid format).'; }
        if ($s && $en) {
            if (strtotime($en) <= strtotime($s)) { $e[] = 'The end must be after the start.'; }
            if ($isNew && strtotime($s) < time() - 60) { $e[] = 'A new event cannot start in the past.'; }
            if (strtotime($en) - strtotime($s) > 60 * 86400) { $e[] = 'An event cannot last more than 60 days.'; }
        }
        $c['starts_at'] = $s ?? ''; $c['ends_at'] = $en ?? '';
        return [$e, $c];
    }

    public function validateActivity(array $in, ?EventModel $event, ?ActivityModel $existing): array
    {
        $e = [];
        $c = [
            'event_id' => positiveInt($in['event_id'] ?? 0), 'title' => trim((string) ($in['title'] ?? '')),
            'description' => trim((string) ($in['description'] ?? '')), 'status' => (string) ($in['status'] ?? 'open'),
        ];
        if (!$event) { $e[] = 'Please choose an existing event.'; }
        foreach ([Validator::text($c['title'], 'Title', 3, 120)] as $err) { if ($err) { $e[] = $err; } }
        if (mb_strlen($c['description']) > 500) { $e[] = 'Description must not exceed 500 characters.'; }
        if (!in_array($c['status'], ActivityModel::STATUSES, true)) { $e[] = 'Invalid status.'; }
        $cap = filter_var($in['capacity'] ?? '', FILTER_VALIDATE_INT);
        $max = filter_var($in['max_per_booking'] ?? '', FILTER_VALIDATE_INT);
        $priceRaw = str_replace(',', '.', trim((string) ($in['price'] ?? '')));
        if ($cap === false || $cap < 1 || $cap > 5000) { $e[] = 'Capacity must be a whole number between 1 and 5000.'; $cap = 1; }
        if ($max === false || $max < 1 || $max > 10) { $e[] = 'Max seats per booking must be between 1 and 10.'; $max = 1; }
        if (!preg_match('/^\d{1,5}(\.\d{1,3})?$/D', $priceRaw)) { $e[] = 'Price must be a positive number (0 for free), max 3 decimals.'; $priceRaw = '0'; }
        $c['capacity'] = (int) $cap; $c['max_per_booking'] = (int) $max; $c['price'] = (float) $priceRaw;
        if ($c['max_per_booking'] > $c['capacity']) { $e[] = 'Max seats per booking cannot exceed the capacity.'; }
        $s = self::parseDt((string) ($in['starts_at'] ?? '')); $en = self::parseDt((string) ($in['ends_at'] ?? ''));
        if (!$s || !$en) { $e[] = 'Start and end date/time are required (valid format).'; }
        elseif (strtotime($en) <= strtotime($s)) { $e[] = 'The end must be after the start.'; }
        elseif ($event && (strtotime($s) < strtotime($event->getStartsAt()) || strtotime($en) > strtotime($event->getEndsAt()))) {
            $e[] = 'The activity must take place within the event dates (' . date('d/m/Y H:i', strtotime($event->getStartsAt())) . ' → ' . date('d/m/Y H:i', strtotime($event->getEndsAt())) . ').';
        }
        if ($existing && $c['capacity'] < $existing->getBooked()) {
            $e[] = 'Capacity cannot be lower than the ' . $existing->getBooked() . ' seats already booked.';
        }
        $c['starts_at'] = $s ?? ''; $c['ends_at'] = $en ?? '';
        return [$e, $c];
    }

    // ---------- Event CRUD ----------
    public function createEvent(array $c, ?string $cover, int $userId): int
    {
        $q = $this->db->prepare('INSERT INTO events (title,category,description,venue,city,address,latitude,longitude,starts_at,ends_at,cover_image,status,featured,created_by) VALUES (:title,:category,:description,:venue,:city,:address,:latitude,:longitude,:starts_at,:ends_at,:cover,:status,:featured,:by)');
        $q->execute(['title' => $c['title'], 'category' => $c['category'], 'description' => $c['description'], 'venue' => $c['venue'], 'city' => $c['city'], 'address' => $c['address'], 'latitude' => $c['latitude'], 'longitude' => $c['longitude'], 'starts_at' => $c['starts_at'], 'ends_at' => $c['ends_at'], 'cover' => $cover, 'status' => $c['status'], 'featured' => $c['featured'], 'by' => $userId ?: null]);
        return (int) $this->db->lastInsertId();
    }

    public function updateEvent(int $id, array $c, ?string $cover): void
    {
        $q = $this->db->prepare('UPDATE events SET title=:title,category=:category,description=:description,venue=:venue,city=:city,address=:address,latitude=:latitude,longitude=:longitude,starts_at=:starts_at,ends_at=:ends_at,status=:status,featured=:featured' . ($cover !== null ? ',cover_image=:cover' : '') . ' WHERE id=:id');
        $p = ['title' => $c['title'], 'category' => $c['category'], 'description' => $c['description'], 'venue' => $c['venue'], 'city' => $c['city'], 'address' => $c['address'], 'latitude' => $c['latitude'], 'longitude' => $c['longitude'], 'starts_at' => $c['starts_at'], 'ends_at' => $c['ends_at'], 'status' => $c['status'], 'featured' => $c['featured'], 'id' => $id];
        if ($cover !== null) { $p['cover'] = $cover; }
        $q->execute($p);
    }

    public function activeReservationCount(int $eventId): int
    {
        $q = $this->db->prepare("SELECT COUNT(*) FROM activity_reservations r JOIN activities a ON a.id=r.activity_id WHERE a.event_id=:e AND r.status IN ('confirmed','waitlisted','checked_in')");
        $q->execute(['e' => $eventId]);
        return (int) $q->fetchColumn();
    }

    public function deleteEvent(int $id): void
    {
        $ev = $this->find($id);
        $this->db->prepare('DELETE FROM events WHERE id=:id')->execute(['id' => $id]);
        if ($ev && $ev->getCoverImage()) { $this->deleteCover($ev->getCoverImage()); }
    }

    public function adminEvents(string $search, string $status, string $category, int $page): array
    {
        $where = ['1=1']; $p = [];
        if ($search !== '') { $where[] = likeAny($p, ['e.title', 'e.venue', 'e.city', 'e.address'], $search); }
        if (in_array($status, EventModel::STATUSES, true)) { $where[] = 'e.status=:s'; $p['s'] = $status; }
        if (isset(EventModel::CATEGORIES[$category])) { $where[] = 'e.category=:c'; $p['c'] = $category; }
        $base = self::EVENT_AGG . ' WHERE ' . implode(' AND ', $where);
        $c = $this->db->prepare('SELECT COUNT(*) FROM (' . $base . ') t'); $c->execute($p);
        $pager = paginate((int) $c->fetchColumn(), $page, 8);
        $q = $this->db->prepare($base . ' ORDER BY e.starts_at DESC LIMIT :l OFFSET :o');
        foreach ($p as $k => $v) { $q->bindValue(':' . $k, $v); }
        $q->bindValue(':l', $pager['perPage'], PDO::PARAM_INT); $q->bindValue(':o', $pager['offset'], PDO::PARAM_INT);
        $q->execute();
        return [array_map([EventModel::class, 'fromArray'], $q->fetchAll()), $pager];
    }

    // ---------- Activity CRUD ----------
    public function saveActivity(?int $id, array $c): int
    {
        $p = ['event_id' => $c['event_id'], 'title' => $c['title'], 'description' => $c['description'], 'starts_at' => $c['starts_at'], 'ends_at' => $c['ends_at'], 'capacity' => $c['capacity'], 'price' => $c['price'], 'max' => $c['max_per_booking'], 'status' => $c['status']];
        if ($id) {
            $p['id'] = $id;
            $this->db->prepare('UPDATE activities SET event_id=:event_id,title=:title,description=:description,starts_at=:starts_at,ends_at=:ends_at,capacity=:capacity,price=:price,max_per_booking=:max,status=:status WHERE id=:id')->execute($p);
            return $id;
        }
        $this->db->prepare('INSERT INTO activities (event_id,title,description,starts_at,ends_at,capacity,price,max_per_booking,status) VALUES (:event_id,:title,:description,:starts_at,:ends_at,:capacity,:price,:max,:status)')->execute($p);
        return (int) $this->db->lastInsertId();
    }

    public function deleteActivity(int $id): void
    {
        $this->db->prepare('DELETE FROM activities WHERE id=:id')->execute(['id' => $id]);
    }

    // ---------- Favourites ----------
    public function toggleSave(int $userId, int $eventId): bool
    {
        $q = $this->db->prepare('DELETE FROM event_saves WHERE user_id=:u AND event_id=:e');
        $q->execute(['u' => $userId, 'e' => $eventId]);
        if ($q->rowCount() > 0) { return false; }
        $this->db->prepare('INSERT IGNORE INTO event_saves (user_id,event_id) VALUES (:u,:e)')->execute(['u' => $userId, 'e' => $eventId]);
        return true;
    }

    public function isSaved(int $userId, int $eventId): bool
    {
        $q = $this->db->prepare('SELECT 1 FROM event_saves WHERE user_id=:u AND event_id=:e');
        $q->execute(['u' => $userId, 'e' => $eventId]);
        return (bool) $q->fetchColumn();
    }

    // ---------- Cover upload ----------
    /** @return array{0:?string,1:?string} [filename, error] */
    public function storeCover(array $file): array
    {
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) { return [null, null]; }
        if ($file['error'] !== UPLOAD_ERR_OK) { return [null, 'The cover image could not be uploaded.']; }
        if ($file['size'] > (int) config('events.max_cover_bytes', 2097152)) { return [null, 'The cover image must not exceed 2 MB.']; }
        $info = @getimagesize($file['tmp_name']);
        $ext = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'][$info['mime'] ?? ''] ?? null;
        if (!$ext || !is_uploaded_file($file['tmp_name'])) { return [null, 'The cover must be a JPG, PNG or WebP image.']; }
        if ($info[0] > 6000 || $info[1] > 6000) { return [null, 'The cover image is too large in pixels (max 6000×6000).']; }
        $dir = __DIR__ . '/../../public/uploads/events/';
        if (!is_dir($dir)) { mkdir($dir, 0755, true); }
        $name = bin2hex(random_bytes(10)) . '.' . $ext;
        if (!move_uploaded_file($file['tmp_name'], $dir . $name)) { return [null, 'The cover image could not be saved.']; }
        return [$name, null];
    }

    public function deleteCover(string $name): void
    {
        if (preg_match('/^[a-f0-9]{20}\.(jpg|png|webp)$/D', $name)) {
            @unlink(__DIR__ . '/../../public/uploads/events/' . $name);
        }
    }

    // ---------- Demo data ----------
    public function seedDefaults(): void
    {
        if ((int) $this->db->query('SELECT COUNT(*) FROM events')->fetchColumn() > 0) { return; }
        $admin = (int) $this->db->query("SELECT id FROM users WHERE role='admin' ORDER BY id LIMIT 1")->fetchColumn();
        $d = static fn(int $days, string $time): string => date('Y-m-d', strtotime(($days >= 0 ? '+' : '-') . abs($days) . ' days')) . ' ' . $time . ':00';
        $events = [
            ['Carthage Jazz Nights', 'music', 'Three evenings of live jazz in the open-air amphitheatre, with Tunisian and international artists.', 'Carthage Amphitheatre', 'Carthage', 6, '18:00', 8, '23:30', 1, [
                ['Opening concert', 'The festival opens with a quartet playing Tunisian jazz fusion.', 6, '20:00', '22:30', 120, 25.0, 4],
                ['Jam session', 'Bring your instrument, open stage after midnight vibes.', 7, '21:00', '23:30', 40, 0.0, 2],
                ['Closing gala', 'Big band finale with a guest vocalist.', 8, '20:30', '23:30', 150, 35.0, 4]]],
            ['Medina Food Walk', 'food', 'Taste your way through the souks: brik, lablabi, makroudh and mint tea with a local guide.', 'Bab Souika Square', 'Tunis', 3, '10:00', 3, '14:00', 1, [
                ['Morning tasting tour', 'Six tasting stops, 3 km walk.', 3, '10:00', '12:30', 12, 30.0, 4],
                ['Pastry workshop', 'Learn to shape makroudh with a family bakery.', 3, '12:45', '14:00', 8, 22.0, 2]]],
            ['Sidi Bou Said Photo Walk', 'tour', 'Golden-hour photography walk through the blue and white alleys with a professional photographer.', 'Sidi Bou Said', 'Sidi Bou Said', 10, '16:00', 10, '19:30', 0, [
                ['Beginner session', 'Phone or camera, all levels welcome.', 10, '16:00', '17:30', 15, 15.0, 3],
                ['Advanced session', 'Composition and editing tips for experienced photographers.', 10, '17:45', '19:30', 10, 20.0, 2]]],
            ['Tunis Urban Run 10K', 'sport', 'A 10 km road race through the lakeside promenade, with a 5 km fun run for beginners.', 'Les Berges du Lac', 'Tunis', 14, '07:30', 14, '12:00', 0, [
                ['10K race', 'Timed race, chip and medal included.', 14, '08:00', '10:30', 300, 20.0, 5],
                ['5K fun run', 'Untimed, family friendly.', 14, '08:30', '10:00', 200, 10.0, 6],
                ['Kids sprint', 'Free 500 m sprint for children under 12.', 14, '10:30', '11:30', 5, 0.0, 2]]],
            ['Ceramic Workshop Nabeul', 'workshop', 'A hands-on pottery day with Nabeul artisans: wheel throwing and traditional glazing.', 'Artisans Quarter', 'Nabeul', 20, '09:30', 20, '17:00', 0, [
                ['Wheel throwing', 'Make your own bowl and take it home after firing.', 20, '09:30', '12:30', 10, 45.0, 2],
                ['Glazing masterclass', 'Traditional Nabeul patterns.', 20, '14:00', '17:00', 10, 40.0, 2]]],
            ['Family Science Day', 'family', 'Interactive experiments, planetarium shows and robotics games for children aged 6 to 14.', 'City of Science', 'Tunis', 5, '09:00', 5, '17:00', 0, [
                ['Planetarium show', 'A 40 minute journey through the solar system.', 5, '10:00', '11:00', 60, 5.0, 6],
                ['Robotics lab', 'Build and program a small robot.', 5, '14:00', '16:00', 3, 12.0, 2]]],
            ['Dar El Jeld Heritage Evening', 'culture', 'An evening of malouf music, storytelling and a candlelit dinner in a restored Medina palace.', 'Dar El Jeld', 'Tunis', 12, '19:00', 12, '22:30', 0, [
                ['Malouf concert', 'Live ensemble in the courtyard.', 12, '19:00', '20:30', 50, 40.0, 4],
                ['Heritage dinner', 'Traditional five-course dinner.', 12, '20:45', '22:30', 30, 65.0, 4]]],
            ['Summer Beach Festival', 'festival', 'Music, street food and beach games, a festival that closed last weekend.', 'La Marsa Beach', 'La Marsa', -9, '12:00', -7, '23:00', 0, [
                ['Beach party', 'Closing night DJ set.', -7, '20:00', '23:00', 400, 15.0, 6]]],
        ];
        $ie = $this->db->prepare("INSERT INTO events (title,category,description,venue,city,starts_at,ends_at,status,featured,created_by) VALUES (?,?,?,?,?,?,?,'published',?,?)");
        $ia = $this->db->prepare('INSERT INTO activities (event_id,title,description,starts_at,ends_at,capacity,price,max_per_booking) VALUES (?,?,?,?,?,?,?,?)');
        foreach ($events as $ev) {
            $ie->execute([$ev[0], $ev[1], $ev[2], $ev[3], $ev[4], $d($ev[5], $ev[6]), $d($ev[7], $ev[8]), $ev[9], $admin ?: null]);
            $eid = (int) $this->db->lastInsertId();
            foreach ($ev[10] as $a) {
                $ia->execute([$eid, $a[0], $a[1], $d($a[2], $a[3]), $d($a[2], $a[4]), $a[5], $a[6], $a[7]]);
            }
        }
        $demo = (int) $this->db->query("SELECT id FROM users WHERE username='demo_user' LIMIT 1")->fetchColumn();
        if ($demo) {
            $svc = new ReservationService();
            foreach (['Opening concert' => 2, 'Morning tasting tour' => 1, 'Planetarium show' => 3] as $title => $seats) {
                $id = (int) $this->db->query('SELECT id FROM activities WHERE title=' . $this->db->quote($title) . ' LIMIT 1')->fetchColumn();
                if ($id) { $svc->reserve($demo, $id, $seats, '', true); }
            }
        }
    }
}
