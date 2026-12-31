<?php
declare(strict_types=1);

/** Back office: CRUD events + activities, reservation desk, analytics. */
class EventAdminController extends Controller
{
    private EventService $events;
    private ReservationService $activity_reservations;

    public function __construct()
    {
        $this->events = new EventService();
        $this->activity_reservations = new ReservationService();
    }

    private function page(string $view, string $current, array $data = []): void
    {
        $this->render($view, $data + ['title' => 'CityUp | Events management', 'currentPage' => $current], true);
    }

    private static function uid(): int { return (int) $_SESSION['user_id']; }

    // ---------------- Events ----------------
    public function index(): void
    {
        $search = mb_substr(query('q'), 0, 100);
        $status = query('status');
        $category = query('category');
        [$items, $pager] = $this->events->adminEvents($search, $status, $category, positiveInt($_GET['p'] ?? 1) ?: 1);
        $this->page('events_admin', 'events-admin', compact('items', 'pager', 'search', 'status', 'category'));
    }

    public function form(): void
    {
        $id = positiveInt($_GET['id'] ?? $_POST['id'] ?? 0);
        $event = $id ? $this->events->find($id) : null;
        if ($id && !$event) { $this->notFound('Event'); }
        $errors = []; $old = null;

        if (isPost()) {
            verifyCsrf();
            [$errors, $clean] = $this->events->validateEvent($_POST, !$event);
            [$cover, $coverError] = $this->events->storeCover($_FILES['cover'] ?? []);
            if ($coverError) { $errors[] = $coverError; }
            if ($event && $clean['status'] === 'cancelled' && $event->getStatus() !== 'cancelled') { /* handled below */ }
            if (!$errors && $event && $clean['status'] !== 'cancelled' && $event->getStatus() === 'cancelled') {
                $errors[] = 'A cancelled event cannot be re-opened. Create a new event instead.';
            }
            if (!$errors && $event && $this->events->activeReservationCount($id) > 0) {
                $q = Database::getConnexion()->prepare('SELECT COUNT(*) FROM activities WHERE event_id=:e AND (starts_at < :s OR ends_at > :n)');
                $q->execute(['e' => $id, 's' => $clean['starts_at'], 'n' => $clean['ends_at']]);
                if ((int) $q->fetchColumn() > 0) { $errors[] = 'Some activities fall outside the new dates. Adjust the activities first.'; }
            }
            if (!$errors) {
                if ($event) {
                    $cancelling = $clean['status'] === 'cancelled' && $event->getStatus() !== 'cancelled';
                    $this->events->updateEvent($id, $clean, $cover);
                    if ($cover && $event->getCoverImage()) { $this->events->deleteCover($event->getCoverImage()); }
                    $n = $cancelling ? $this->activity_reservations->cancelEvent($id) : 0;
                    Audit::log('event.update', 'event', $id, $clean['title']);
                    flash('success', 'Event updated.' . ($cancelling ? " Event cancelled, $n reservation(s) cancelled." : ''));
                } else {
                    $id = $this->events->createEvent($clean, $cover, self::uid());
                    Audit::log('event.create', 'event', $id, $clean['title']);
                    flash('success', 'Event created. You can now add its activities.');
                    redirectTo('activity-form', ['event_id' => $id]);
                }
                redirectTo('events-admin');
            }
            if ($cover) { $this->events->deleteCover($cover); }
            $old = $_POST;
        }
        $this->page('event_form', 'events-admin', compact('event', 'errors', 'old'));
    }

    public function delete(): void
    {
        verifyCsrf();
        $id = positiveInt($_POST['id'] ?? 0);
        $event = $id ? $this->events->find($id) : null;
        if (!$event) { $this->notFound('Event'); }
        if ($this->events->activeReservationCount($id) > 0) {
            flash('error', 'This event still has active reservations. Cancel the event first (this notifies and cancels every reservation), then delete it.');
            redirectTo('events-admin');
        }
        $this->events->deleteEvent($id);
        Audit::log('event.delete', 'event', $id, $event->getTitle());
        flash('success', 'Event « ' . $event->getTitle() . ' » deleted with its activities.');
        redirectTo('events-admin');
    }

    // ---------------- Activities ----------------
    public function activities(): void
    {
        $eventId = positiveInt($_GET['event_id'] ?? 0);
        $status = query('status'); $search = mb_substr(query('q'), 0, 100);
        [$items, $pager] = $this->events->allActivities($eventId, $status, $search, positiveInt($_GET['p'] ?? 1) ?: 1);
        $this->page('activities_admin', 'activities-admin', ['items' => $items, 'pager' => $pager, 'eventId' => $eventId, 'status' => $status, 'search' => $search, 'eventOptions' => $this->events->eventOptions()]);
    }

    public function activityForm(): void
    {
        $id = positiveInt($_GET['id'] ?? $_POST['id'] ?? 0);
        $activity = $id ? $this->events->findActivity($id) : null;
        if ($id && !$activity) { $this->notFound('Activity'); }
        $errors = []; $old = null;
        $eventId = positiveInt($_POST['event_id'] ?? $_GET['event_id'] ?? ($activity ? $activity->getEventId() : 0));

        if (isPost()) {
            verifyCsrf();
            $event = $eventId ? $this->events->find($eventId) : null;
            [$errors, $clean] = $this->events->validateActivity($_POST, $event, $activity);
            if (!$errors && $event && $event->getStatus() === 'cancelled') { $errors[] = 'This event is cancelled: activities cannot be added or changed.'; }
            if (!$errors && $activity && $activity->getEventId() !== $clean['event_id'] && $activity->getBooked() > 0) {
                $errors[] = 'This activity has reservations: it cannot be moved to another event.';
            }
            if (!$errors) {
                $aid = $this->events->saveActivity($id ?: null, $clean);
                if ($id && ($clean['starts_at'] !== $activity->getStartsAt())) { /* time changed */ }
                if ($id) { $this->activity_reservations->promoteWaitlist($aid); }
                Audit::log($id ? 'activity.update' : 'activity.create', 'activity', $aid, $clean['title']);
                flash('success', $id ? 'Activity updated.' : 'Activity created.');
                redirectTo('activities-admin', ['event_id' => $clean['event_id']]);
            }
            $old = $_POST;
        }
        $this->page('activity_form', 'activities-admin', ['activity' => $activity, 'errors' => $errors, 'old' => $old, 'eventId' => $eventId, 'eventOptions' => $this->events->eventOptions()]);
    }

    public function activityDelete(): void
    {
        verifyCsrf();
        $id = positiveInt($_POST['id'] ?? 0);
        $a = $id ? $this->events->findActivity($id) : null;
        if (!$a) { $this->notFound('Activity'); }
        $q = Database::getConnexion()->prepare("SELECT COUNT(*) FROM activity_reservations WHERE activity_id=:a AND status IN ('confirmed','waitlisted','checked_in')");
        $q->execute(['a' => $id]);
        if ((int) $q->fetchColumn() > 0) {
            flash('error', 'This activity has active reservations. Set it to « cancelled » instead of deleting it.');
            redirectTo('activities-admin', ['event_id' => $a->getEventId()]);
        }
        $this->events->deleteActivity($id);
        Audit::log('activity.delete', 'activity', $id, $a->getTitle());
        flash('success', 'Activity deleted.');
        redirectTo('activities-admin', ['event_id' => $a->getEventId()]);
    }

    // ---------------- Reservations ----------------
    private function resFilters(): array
    {
        return ['q' => mb_substr(query('q'), 0, 100), 'status' => query('status'), 'event' => positiveInt($_GET['event'] ?? 0), 'activity' => positiveInt($_GET['activity'] ?? 0)];
    }

    public function reservationsList(): void
    {
        $f = $this->resFilters();
        [$items, $pager] = $this->activity_reservations->admin($f, positiveInt($_GET['p'] ?? 1) ?: 1);
        $this->page('reservations_admin', 'reservations-admin', ['items' => $items, 'pager' => $pager, 'f' => $f, 'eventOptions' => $this->events->eventOptions(), 'cancelHours' => (int) config('events.cancel_deadline_hours', 2)]);
    }

    public function reservationAction(): void
    {
        verifyCsrf();
        $id = positiveInt($_POST['id'] ?? 0);
        $action = post('action');
        [$ok, $msg] = match ($action) {
            'checkin' => $this->activity_reservations->checkIn($id),
            'noshow' => $this->activity_reservations->markNoShow($id),
            'cancel' => $this->activity_reservations->cancel($id, self::uid(), true),
            default => [false, 'Unknown action.'],
        };
        flash($ok ? 'success' : 'error', $msg);
        $back = ['q' => post('return_q'), 'status' => post('return_status'), 'p' => post('return_p')];
        redirectTo('reservations-admin', array_filter($back, static fn($v) => $v !== ''));
    }

    public function export(): void
    {
        [$items] = $this->activity_reservations->admin($this->resFilters(), 1, true);
        Audit::log('reservation.export', 'reservation', null, count($items) . ' rows');
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="cityup-reservations-' . date('Ymd') . '.csv"');
        echo $this->activity_reservations->csv($items);
        exit;
    }

    // ---------------- Analytics ----------------
    public function stats(): void
    {
        $s = new EventStatsService();
        $this->page('events_stats', 'events-stats', ['o' => $s->overview(), 'top' => $s->topEvents(), 'full' => $s->almostFull(), 'cats' => $s->byCategory(), 'trend' => $s->trend(14)]);
    }
}
