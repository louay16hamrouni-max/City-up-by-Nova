<?php
declare(strict_types=1);

/** Front office: browse events, reserve, manage my reservations. */
class EventController extends Controller
{
    private EventService $events;
    private ReservationService $reservations;

    public function __construct()
    {
        $this->events = new EventService();
        $this->reservations = new ReservationService();
    }

    private static function uid(): int
    {
        return AuthController::isAuthenticated() ? (int) $_SESSION['user_id'] : 0;
    }

    public function index(): void
    {
        $sort = query('sort', 'soon');
        $when = query('when', 'upcoming');
        $f = [
            'q' => mb_substr(query('q'), 0, 100),
            'category' => isset(EventModel::CATEGORIES[query('category')]) ? query('category') : '',
            'when' => in_array($when, ['upcoming', 'week', 'month', 'past'], true) ? $when : 'upcoming',
            'sort' => in_array($sort, ['soon', 'popular', 'cheap', 'new'], true) ? $sort : 'soon',
            'free' => query('free') === '1',
            'saved' => query('saved') === '1' && self::uid() > 0,
        ];
        $uid = self::uid();
        [$events, $pager] = $this->events->search($f, $uid, positiveInt($_GET['p'] ?? 1) ?: 1);
        $showHero = !$f['q'] && !$f['category'] && $f['when'] === 'upcoming' && !$f['free'] && !$f['saved'] && $pager['page'] === 1;
        $this->render('events', [
            'title' => 'CityUp | Events & Activities', 'currentPage' => 'events',
            'events' => $events, 'pager' => $pager, 'f' => $f,
            'featured' => $showHero ? $this->events->featured($uid) : [],
            'counts' => $this->events->categoryCounts(),
            'next' => $uid ? $this->reservations->nextUpcoming($uid) : null,
        ]);
    }

    public function activities(): void
    {
        $uid = self::uid();
        $search = mb_substr(trim(query('q')), 0, 100);
        $items = $this->events->publicActivities($uid, $search);
        $this->render('activities', [
            'title' => 'CityUp | Activities', 'currentPage' => 'activities',
            'items' => $items, 'search' => $search,
        ]);
    }

    public function show(): void
    {
        $id = positiveInt($_GET['id'] ?? 0);
        $event = $id ? $this->events->find($id) : null;
        if (!$event || ($event->getStatus() !== 'published' && !canAccessBackOffice())) { $this->notFound('Event'); }
        $uid = self::uid();
        $event->setSaved($uid ? $this->events->isSaved($uid, $id) : false);
        $this->render('event_show', [
            'title' => 'CityUp | ' . $event->getTitle(), 'currentPage' => 'events',
            'event' => $event, 'activities' => $this->events->activitiesFor($id, $uid),
            'related' => $this->events->related($event),
            'cancelHours' => (int) config('events.cancel_deadline_hours', 2),
        ]);
    }

    public function toggleSave(): void
    {
        verifyCsrf();
        $id = positiveInt($_POST['id'] ?? 0);
        $event = $id ? $this->events->find($id) : null;
        if (!$event) { $this->notFound('Event'); }
        $now = $this->events->toggleSave(self::uid(), $id);
        flash('success', $now ? 'Saved to your favourites.' : 'Removed from your favourites.');
        $this->backTo();
    }

    public function reserve(): void
    {
        verifyCsrf();
        $activityId = positiveInt($_POST['activity_id'] ?? 0);
        $seats = filter_var($_POST['seats'] ?? '', FILTER_VALIDATE_INT);
        $activity = $activityId ? $this->events->findActivity($activityId) : null;
        if (!$activity) { $this->notFound('Activity'); }
        if ($seats === false) {
            flash('error', 'Please choose a valid number of seats.');
            redirectTo('event', ['id' => $activity->getEventId()]);
        }
        [$ok, $msg, $rid] = $this->reservations->reserve(self::uid(), $activityId, (int) $seats, post('note'));
        flash($ok ? 'success' : 'error', $msg);
        if ($ok) { redirectTo('reservation-ticket', ['id' => $rid]); }
        redirectTo('event', ['id' => $activity->getEventId()]);
    }

    public function cancel(): void
    {
        verifyCsrf();
        [$ok, $msg] = $this->reservations->cancel(positiveInt($_POST['id'] ?? 0), self::uid(), false);
        flash($ok ? 'success' : 'error', $msg);
        redirectTo('my-reservations');
    }

    public function mine(): void
    {
        $tab = query('tab', 'upcoming');
        $tab = in_array($tab, ['upcoming', 'past', 'cancelled'], true) ? $tab : 'upcoming';
        $uid = self::uid();
        $this->render('my_reservations', [
            'title' => 'CityUp | My reservations', 'currentPage' => 'my-reservations',
            'tab' => $tab, 'items' => $this->reservations->forUser($uid, $tab),
            'counts' => $this->reservations->counts($uid),
            'cancelHours' => (int) config('events.cancel_deadline_hours', 2),
        ]);
    }

    private function ownReservation(): ReservationModel
    {
        $r = $this->reservations->find(positiveInt($_GET['id'] ?? 0));
        if (!$r || ($r->getUserId() !== self::uid() && !canAccessBackOffice())) { $this->notFound('Reservation'); }
        return $r;
    }

    public function ticket(): void
    {
        $r = $this->ownReservation();
        $this->render('reservation_ticket', [
            'title' => 'CityUp | Ticket ' . $r->getCode(), 'currentPage' => 'my-reservations',
            'r' => $r, 'cancelHours' => (int) config('events.cancel_deadline_hours', 2),
        ]);
    }

    public function ics(): void
    {
        $r = $this->ownReservation();
        if (!in_array($r->getStatus(), ['confirmed', 'checked_in'], true)) { abort(400, 'Only confirmed reservations can be added to a calendar.'); }
        header('Content-Type: text/calendar; charset=utf-8');
        header('Content-Disposition: attachment; filename="cityup-' . $r->getCode() . '.ics"');
        echo $this->reservations->ics($r);
        exit;
    }

    private function backTo(): never
    {
        $id = positiveInt($_POST['return_id'] ?? 0);
        if ($id) { redirectTo('event', ['id' => $id]); }
        redirectTo('events');
    }
}
