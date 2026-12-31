<?php
declare(strict_types=1);

/** All business rules of event reservations: capacity, waiting list, overlap, deadline, anti-spam. */
final class ReservationService
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnexion();
    }

    private const SELECT =
        "SELECT r.*, u.username, u.email, a.title AS activity_title, a.starts_at AS activity_start, a.ends_at AS activity_end,
                e.id AS event_id, e.title AS event_title, e.venue, e.category,
                CASE WHEN r.status='waitlisted' THEN (SELECT COUNT(*) FROM activity_reservations w WHERE w.activity_id=r.activity_id AND w.status='waitlisted' AND w.id <= r.id) ELSE 0 END AS queue_pos
         FROM activity_reservations r
         JOIN users u ON u.id=r.user_id
         JOIN activities a ON a.id=r.activity_id
         JOIN events e ON e.id=a.event_id";

    private static function code(): string
    {
        return 'CU-' . strtoupper(substr(bin2hex(random_bytes(5)), 0, 10));
    }

    /** @return array{0:bool,1:string,2:?int} ok, message, reservation id */
    public function reserve(int $userId, int $activityId, int $seats, string $note, bool $seed = false): array
    {
        $note = trim($note);
        if (mb_strlen($note) > 200) { return [false, 'The note must not exceed 200 characters.', null]; }
        $cfg = (array) config('events');
        $this->db->beginTransaction();
        try {
            $q = $this->db->prepare("SELECT a.*, e.status AS event_status, e.title AS event_title FROM activities a JOIN events e ON e.id=a.event_id WHERE a.id=:id FOR UPDATE");
            $q->execute(['id' => $activityId]);
            $a = $q->fetch();
            if (!$a) { return $this->fail('This activity does not exist.'); }
            if ($a['event_status'] !== 'published') { return $this->fail('This event is not open for reservations.'); }
            if ($a['status'] === 'cancelled') { return $this->fail('This activity has been cancelled.'); }
            if ($a['status'] === 'closed') { return $this->fail('Reservations are closed for this activity.'); }
            if (!$seed && strtotime($a['starts_at']) <= time()) { return $this->fail('This activity has already started.'); }
            if ($seats < 1 || $seats > (int) $a['max_per_booking']) { return $this->fail('You can book between 1 and ' . $a['max_per_booking'] . ' seats for this activity.'); }

            $q = $this->db->prepare("SELECT COUNT(*) FROM activity_reservations WHERE user_id=:u AND activity_id=:a AND status IN ('confirmed','waitlisted','checked_in')");
            $q->execute(['u' => $userId, 'a' => $activityId]);
            if ((int) $q->fetchColumn() > 0) { return $this->fail('You already have a reservation for this activity.'); }

            if (!$seed) {
                $q = $this->db->prepare('SELECT COUNT(*) FROM activity_reservations WHERE user_id=:u AND created_at >= :t');
                $q->execute(['u' => $userId, 't' => date('Y-m-d H:i:s', time() - (int) $cfg['throttle_minutes'] * 60)]);
                if ((int) $q->fetchColumn() >= (int) $cfg['throttle_max']) {
                    return $this->fail('Too many reservations in a short time. Please wait ' . $cfg['throttle_minutes'] . ' minutes and try again.');
                }
                $q = $this->db->prepare("SELECT COUNT(*) FROM activity_reservations r JOIN activities a ON a.id=r.activity_id WHERE r.user_id=:u AND r.status IN ('confirmed','waitlisted') AND a.starts_at > :n");
                $q->execute(['u' => $userId, 'n' => date('Y-m-d H:i:s')]);
                if ((int) $q->fetchColumn() >= (int) $cfg['max_active_per_user']) { return $this->fail('You have reached the limit of ' . $cfg['max_active_per_user'] . ' upcoming reservations.'); }
            }

            $q = $this->db->prepare("SELECT a.title FROM activity_reservations r JOIN activities a ON a.id=r.activity_id WHERE r.user_id=:u AND r.status IN ('confirmed','checked_in') AND a.starts_at < :e AND a.ends_at > :s LIMIT 1");
            $q->execute(['u' => $userId, 'e' => $a['ends_at'], 's' => $a['starts_at']]);
            if ($clash = $q->fetchColumn()) { return $this->fail('Schedule conflict: you are already booked on « ' . $clash . ' » at the same time.'); }

            $q = $this->db->prepare("SELECT COALESCE(SUM(seats),0) FROM activity_reservations WHERE activity_id=:a AND status IN ('confirmed','checked_in')");
            $q->execute(['a' => $activityId]);
            $left = (int) $a['capacity'] - (int) $q->fetchColumn();
            $q = $this->db->prepare("SELECT COUNT(*) FROM activity_reservations WHERE activity_id=:a AND status='waitlisted'");
            $q->execute(['a' => $activityId]);
            $status = ($seats <= $left && (int) $q->fetchColumn() === 0) ? 'confirmed' : 'waitlisted';

            $ins = $this->db->prepare('INSERT INTO activity_reservations (code,user_id,activity_id,seats,total_price,status,note,created_at) VALUES (:c,:u,:a,:s,:t,:st,:n,:ca)');
            $ins->execute(['ca' => date('Y-m-d H:i:s', $seed ? time() - 86400 : time()), 'c' => self::code(), 'u' => $userId, 'a' => $activityId, 's' => $seats, 't' => round((float) $a['price'] * $seats, 3), 'st' => $status, 'n' => $note]);
            $id = (int) $this->db->lastInsertId();
            $this->db->commit();
            if (!$seed) { Audit::log('reservation.create', 'reservation', $id, $status . ' · ' . $a['title'] . ' x' . $seats); }
            return [true, $status === 'confirmed' ? 'Reservation confirmed! Your ticket is ready.' : 'The activity is full: you were added to the waiting list. We will confirm you automatically if seats free up.', $id];
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) { $this->db->rollBack(); }
            throw $e;
        }
    }

    private function fail(string $msg): array
    {
        $this->db->rollBack();
        return [false, $msg, null];
    }

    public function find(int $id): ?ReservationModel
    {
        $q = $this->db->prepare(self::SELECT . ' WHERE r.id=:id');
        $q->execute(['id' => $id]);
        $r = $q->fetch();
        return $r ? ReservationModel::fromArray($r) : null;
    }

    /** @return array{0:bool,1:string} */
    public function cancel(int $id, int $actorId, bool $isStaff): array
    {
        $res = $this->find($id);
        if (!$res || (!$isStaff && $res->getUserId() !== $actorId)) { return [false, 'Reservation not found.']; }
        if (!in_array($res->getStatus(), ['confirmed', 'waitlisted'], true)) { return [false, 'This reservation can no longer be cancelled.']; }
        $hours = (int) config('events.cancel_deadline_hours', 2);
        if (!$isStaff && !$res->canCancel($hours)) { return [false, "Cancellation is only possible until $hours hours before the activity starts."]; }
        $this->db->prepare("UPDATE activity_reservations SET status='cancelled', cancelled_at=:t WHERE id=:id")->execute(['t' => date('Y-m-d H:i:s'), 'id' => $id]);
        Audit::log('reservation.cancel', 'reservation', $id, $res->getCode() . ($isStaff ? ' (staff)' : ''));
        $promoted = $this->promoteWaitlist($res->getActivityId());
        $msg = 'Reservation cancelled.';
        if ($promoted) { $msg .= ' ' . count($promoted) . ' person(s) from the waiting list were confirmed.'; }
        return [true, $msg];
    }

    /** Confirms waiting-list entries (first come, first served) while they fit. @return int[] */
    public function promoteWaitlist(int $activityId): array
    {
        $promoted = [];
        $this->db->beginTransaction();
        try {
            $q = $this->db->prepare('SELECT capacity, starts_at, ends_at, status FROM activities WHERE id=:id FOR UPDATE');
            $q->execute(['id' => $activityId]);
            $a = $q->fetch();
            if ($a && $a['status'] === 'open' && strtotime($a['starts_at']) > time()) {
                $q = $this->db->prepare("SELECT COALESCE(SUM(seats),0) FROM activity_reservations WHERE activity_id=:a AND status IN ('confirmed','checked_in')");
                $q->execute(['a' => $activityId]);
                $left = (int) $a['capacity'] - (int) $q->fetchColumn();
                $w = $this->db->prepare("SELECT id, user_id, seats FROM activity_reservations WHERE activity_id=:a AND status='waitlisted' ORDER BY id");
                $w->execute(['a' => $activityId]);
                foreach ($w->fetchAll() as $row) {
                    if ((int) $row['seats'] > $left) { break; }
                    $c = $this->db->prepare("SELECT COUNT(*) FROM activity_reservations r JOIN activities x ON x.id=r.activity_id WHERE r.user_id=:u AND r.status IN ('confirmed','checked_in') AND x.starts_at < :e AND x.ends_at > :s");
                    $c->execute(['u' => $row['user_id'], 'e' => $a['ends_at'], 's' => $a['starts_at']]);
                    if ((int) $c->fetchColumn() > 0) { continue; }
                    $this->db->prepare("UPDATE activity_reservations SET status='confirmed' WHERE id=:id")->execute(['id' => $row['id']]);
                    $left -= (int) $row['seats'];
                    $promoted[] = (int) $row['id'];
                    Audit::log('reservation.promote', 'reservation', (int) $row['id'], 'waiting list -> confirmed');
                }
            }
            $this->db->commit();
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) { $this->db->rollBack(); }
            throw $e;
        }
        return $promoted;
    }

    /** @return array{0:bool,1:string} */
    public function checkIn(int $id): array
    {
        $r = $this->find($id);
        if (!$r) { return [false, 'Reservation not found.']; }
        if ($r->getStatus() === 'checked_in') { return [false, 'This ticket was already checked in at ' . substr((string) $r->getCheckedInAt(), 11, 5) . '.']; }
        if ($r->getStatus() !== 'confirmed') { return [false, 'Only confirmed reservations can be checked in (current: ' . $r->getStatusLabel() . ').']; }
        if (time() < strtotime($r->getActivityStart()) - 2 * 3600) { return [false, 'Check-in opens 2 hours before the activity starts.']; }
        if (time() > strtotime($r->getActivityEnd())) { return [false, 'The activity is over. Mark it as no-show instead.']; }
        $this->db->prepare("UPDATE activity_reservations SET status='checked_in', checked_in_at=:t WHERE id=:id")->execute(['t' => date('Y-m-d H:i:s'), 'id' => $id]);
        Audit::log('reservation.checkin', 'reservation', $id, $r->getCode());
        return [true, 'Checked in: ' . $r->getUsername() . ' (' . $r->getSeats() . ' seat(s)).'];
    }

    /** @return array{0:bool,1:string} */
    public function markNoShow(int $id): array
    {
        $r = $this->find($id);
        if (!$r || $r->getStatus() !== 'confirmed') { return [false, 'Only confirmed reservations can be marked as no-show.']; }
        if (time() < strtotime($r->getActivityEnd())) { return [false, 'You can only mark a no-show once the activity is over.']; }
        $this->db->prepare("UPDATE activity_reservations SET status='no_show' WHERE id=:id")->execute(['id' => $id]);
        Audit::log('reservation.noshow', 'reservation', $id, $r->getCode());
        return [true, 'Marked as no-show.'];
    }

    /** Cancels an event and every active reservation on it. */
    public function cancelEvent(int $eventId): int
    {
        $this->db->prepare("UPDATE events SET status='cancelled' WHERE id=:e")->execute(['e' => $eventId]);
        $this->db->prepare("UPDATE activities SET status='cancelled' WHERE event_id=:e")->execute(['e' => $eventId]);
        $q = $this->db->prepare("UPDATE activity_reservations r JOIN activities a ON a.id=r.activity_id SET r.status='cancelled', r.cancelled_at=:t WHERE a.event_id=:e AND r.status IN ('confirmed','waitlisted')");
        $q->execute(['t' => date('Y-m-d H:i:s'), 'e' => $eventId]);
        return $q->rowCount();
    }

    // ---------- Lists ----------
    public function forUser(int $userId, string $tab): array
    {
        $now = date('Y-m-d H:i:s');
        $where = match ($tab) {
            'past' => "r.status IN ('confirmed','checked_in','no_show') AND a.ends_at < :n",
            'cancelled' => "r.status = 'cancelled'",
            default => "r.status IN ('confirmed','waitlisted','checked_in') AND a.ends_at >= :n",
        };
        $q = $this->db->prepare(self::SELECT . ' WHERE r.user_id=:u AND ' . $where . ($tab === 'cancelled' ? '' : '') . ' ORDER BY ' . ($tab === 'upcoming' ? 'a.starts_at ASC' : 'a.starts_at DESC'));
        $p = ['u' => $userId];
        if ($tab !== 'cancelled') { $p['n'] = $now; }
        $q->execute($p);
        return array_map([ReservationModel::class, 'fromArray'], $q->fetchAll());
    }

    public function counts(int $userId): array
    {
        $out = ['upcoming' => 0, 'past' => 0, 'cancelled' => 0];
        foreach (array_keys($out) as $t) { $out[$t] = count($this->forUser($userId, $t)); }
        return $out;
    }

    public function nextUpcoming(int $userId): ?ReservationModel
    {
        $q = $this->db->prepare(self::SELECT . " WHERE r.user_id=:u AND r.status='confirmed' AND a.starts_at > :n AND a.starts_at <= :m ORDER BY a.starts_at LIMIT 1");
        $q->execute(['u' => $userId, 'n' => date('Y-m-d H:i:s'), 'm' => date('Y-m-d H:i:s', strtotime('+48 hours'))]);
        $r = $q->fetch();
        return $r ? ReservationModel::fromArray($r) : null;
    }

    public function admin(array $f, int $page, bool $all = false): array
    {
        $where = ['1=1']; $p = [];
        if ($f['q'] !== '') { $where[] = likeAny($p, ['u.username', 'u.email', 'r.code', 'a.title', 'e.title'], $f['q']); }
        if (in_array($f['status'], ReservationModel::STATUSES, true)) { $where[] = 'r.status=:s'; $p['s'] = $f['status']; }
        if ($f['event']) { $where[] = 'e.id=:ev'; $p['ev'] = $f['event']; }
        if ($f['activity']) { $where[] = 'a.id=:ac'; $p['ac'] = $f['activity']; }
        $from = ' WHERE ' . implode(' AND ', $where);
        $c = $this->db->prepare('SELECT COUNT(*) FROM activity_reservations r JOIN users u ON u.id=r.user_id JOIN activities a ON a.id=r.activity_id JOIN events e ON e.id=a.event_id' . $from);
        $c->execute($p);
        $pager = paginate((int) $c->fetchColumn(), $page, 12);
        $sql = self::SELECT . $from . ' ORDER BY r.created_at DESC, r.id DESC' . ($all ? '' : ' LIMIT :l OFFSET :o');
        $q = $this->db->prepare($sql);
        foreach ($p as $k => $v) { $q->bindValue(':' . $k, $v); }
        if (!$all) { $q->bindValue(':l', $pager['perPage'], PDO::PARAM_INT); $q->bindValue(':o', $pager['offset'], PDO::PARAM_INT); }
        $q->execute();
        return [array_map([ReservationModel::class, 'fromArray'], $q->fetchAll()), $pager];
    }

    public function csv(array $rows): string
    {
        $fh = fopen('php://temp', 'w+');
        fputcsv($fh, ['Code', 'User', 'Email', 'Event', 'Activity', 'Start', 'Seats', 'Total (TND)', 'Status', 'Booked at'], ',', '"', '\\');
        foreach ($rows as $r) {
            $safe = static fn(string $v): string => preg_match('/^[=+\-@\t\r]/', $v) ? "'" . $v : $v;
            fputcsv($fh, [$r->getCode(), $safe($r->getUsername()), $safe($r->getEmail()), $safe($r->getEventTitle()), $safe($r->getActivityTitle()), $r->getActivityStart(), $r->getSeats(), number_format($r->getTotalPrice(), 3, '.', ''), $r->getStatus(), $r->getCreatedAt()], ',', '"', '\\');
        }
        rewind($fh);
        return "\xEF\xBB\xBF" . stream_get_contents($fh);
    }

    public function ics(ReservationModel $r): string
    {
        $fmt = static fn(string $d): string => gmdate('Ymd\THis\Z', strtotime($d));
        $esc = static fn(string $s): string => str_replace(["\\", ";", ",", "\n", "\r"], ["\\\\", "\\;", "\\,", "\\n", ''], $s);
        return implode("\r\n", [
            'BEGIN:VCALENDAR', 'VERSION:2.0', 'PRODID:-//CityUp//Events//EN', 'CALSCALE:GREGORIAN', 'METHOD:PUBLISH',
            'BEGIN:VEVENT', 'UID:' . $r->getCode() . '@cityup.local', 'DTSTAMP:' . gmdate('Ymd\THis\Z'),
            'DTSTART:' . $fmt($r->getActivityStart()), 'DTEND:' . $fmt($r->getActivityEnd()),
            'SUMMARY:' . $esc($r->getEventTitle() . ' - ' . $r->getActivityTitle()),
            'LOCATION:' . $esc($r->getVenue()),
            'DESCRIPTION:' . $esc('Ticket ' . $r->getCode() . ' - ' . $r->getSeats() . ' seat(s)'),
            'BEGIN:VALARM', 'TRIGGER:-PT2H', 'ACTION:DISPLAY', 'DESCRIPTION:Reminder', 'END:VALARM',
            'END:VEVENT', 'END:VCALENDAR', '',
        ]);
    }
}
