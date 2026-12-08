<?php
declare(strict_types=1);

class ReviewController extends Controller
{
    private const MIN_VOTES_FOR_RANKING = 3;
    private const PER_PAGE = 6;

    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnexion();
    }

    private const REVIEW_SELECT =
        'SELECT r.*, u.username AS author_name, t.name AS target_name, t.type AS target_type
         FROM reviews r
         JOIN users u ON u.id = r.user_id
         JOIN review_targets t ON t.id = r.target_id';

    private function targetsWithStats(): array
    {
        $rows = $this->db->query(
            "SELECT t.id, t.name, t.type, t.created_at,
                    COUNT(r.id) AS review_count,
                    COALESCE(AVG(r.rating), 0) AS average_rating
             FROM review_targets t
             LEFT JOIN reviews r ON r.target_id = t.id AND r.status = 'approved'
             GROUP BY t.id, t.name, t.type, t.created_at
             ORDER BY t.name"
        )->fetchAll();
        return array_map([TargetModel::class, 'fromArray'], $rows);
    }

    private function ranking(array $targets): array
    {
        $global = (float) $this->db->query("SELECT COALESCE(AVG(rating), 0) FROM reviews WHERE status = 'approved'")->fetchColumn();
        $m = self::MIN_VOTES_FOR_RANKING;
        $ranked = [];
        foreach ($targets as $t) {
            $v = $t->getReviewCount();
            if ($v === 0) {
                continue;
            }
            $ranked[] = ['target' => $t, 'score' => ($v / ($v + $m)) * $t->getAverageRating() + ($m / ($v + $m)) * $global];
        }
        usort($ranked, static fn(array $a, array $b): int => $b['score'] <=> $a['score']);
        return array_slice($ranked, 0, 3);
    }

    public function index(): void
    {
        $targets = $this->targetsWithStats();
        $filterTarget = positiveInt($_GET['t'] ?? null);
        $sort = query('sort', 'recent');
        if (!in_array($sort, ['recent', 'best', 'worst'], true)) {
            $sort = 'recent';
        }

        $where = " WHERE r.status = 'approved'" . ($filterTarget ? ' AND r.target_id = :t' : '');
        $params = $filterTarget ? ['t' => $filterTarget] : [];
        $q = $this->db->prepare('SELECT COUNT(*) FROM reviews r' . $where);
        $q->execute($params);
        $pager = paginate((int) $q->fetchColumn(), positiveInt($_GET['p'] ?? 1) ?: 1, self::PER_PAGE);

        $order = ['recent' => 'r.created_at DESC', 'best' => 'r.rating DESC, r.created_at DESC', 'worst' => 'r.rating ASC, r.created_at DESC'][$sort];
        $q = $this->db->prepare(self::REVIEW_SELECT . $where . ' ORDER BY ' . $order . ' LIMIT :limit OFFSET :offset');
        foreach ($params as $k => $v) {
            $q->bindValue(':' . $k, $v, PDO::PARAM_INT);
        }
        $q->bindValue(':limit', $pager['perPage'], PDO::PARAM_INT);
        $q->bindValue(':offset', $pager['offset'], PDO::PARAM_INT);
        $q->execute();
        $items = array_map([ReviewModel::class, 'fromArray'], $q->fetchAll());

        $mine = [];
        $edit = null;
        if (AuthController::isAuthenticated()) {
            $q = $this->db->prepare(self::REVIEW_SELECT . ' WHERE r.user_id = :u ORDER BY r.updated_at DESC');
            $q->execute(['u' => (int) $_SESSION['user_id']]);
            $mine = array_map([ReviewModel::class, 'fromArray'], $q->fetchAll());
            $editId = positiveInt($_GET['edit'] ?? null);
            foreach ($mine as $r) {
                if ($r->getId() === $editId) {
                    $edit = $r;
                }
            }
        }

        $this->renderIndex(compact('targets', 'items', 'mine', 'edit', 'pager', 'filterTarget', 'sort') + [
            'ranking' => $this->ranking($targets), 'errors' => [], 'old' => null,
        ]);
    }

    private function reportedIds(array $items): array
    {
        if (!AuthController::isAuthenticated() || !$items) {
            return [];
        }
        $ids = array_map(static fn(ReviewModel $r): int => $r->getId(), $items);
        $marks = implode(',', array_fill(0, count($ids), '?'));
        $q = $this->db->prepare('SELECT review_id FROM review_reports WHERE user_id = ? AND review_id IN (' . $marks . ')');
        $q->execute(array_merge([(int) $_SESSION['user_id']], $ids));
        return array_map('intval', $q->fetchAll(PDO::FETCH_COLUMN));
    }

    private function renderIndex(array $data): void
    {
        $data['reported'] = $this->reportedIds($data['items'] ?? []);
        $this->render('reviews', $data + ['title' => 'CityUp | Avis & Évaluations', 'currentPage' => 'reviews']);
    }

    public function save(): void
    {
        verifyCsrf();
        $userId = (int) $_SESSION['user_id'];
        $id = positiveInt($_POST['id'] ?? null);
        $input = [
            'target_id' => positiveInt($_POST['target_id'] ?? null),
            'rating'    => (int) ($_POST['rating'] ?? 0),
            'comment'   => post('comment'),
        ];

        $errors = Validator::collect(
            Validator::intRange($input['rating'], 1, 5, 'Rating'),
            Validator::text($input['comment'], 'Comment', 10, 1200)
        );

        $existing = null;
        if ($id) {
            $q = $this->db->prepare('SELECT * FROM reviews WHERE id = :id AND user_id = :u');
            $q->execute(['id' => $id, 'u' => $userId]);
            $existing = $q->fetch();
            if (!$existing) {
                abort(403, 'You can only edit your own reviews.');
            }
            $input['target_id'] = (int) $existing['target_id'];
        } else {
            $q = $this->db->prepare('SELECT id FROM review_targets WHERE id = :id');
            $q->execute(['id' => $input['target_id']]);
            if (!$q->fetch()) {
                $errors[] = 'Please choose a business, event or place from the list.';
            } else {
                $q = $this->db->prepare('SELECT id FROM reviews WHERE user_id = :u AND target_id = :t');
                $q->execute(['u' => $userId, 't' => $input['target_id']]);
                if ($q->fetch()) {
                    $errors[] = 'You already reviewed this place. Edit your existing review instead.';
                }
            }
        }

        if (!$errors) {
            if ($existing) {
                $q = $this->db->prepare("UPDATE reviews SET rating = :r, comment = :c, status = 'pending', moderated_by = NULL WHERE id = :id AND user_id = :u");
                $q->execute(['r' => $input['rating'], 'c' => $input['comment'], 'id' => $id, 'u' => $userId]);
            } else {
                $q = $this->db->prepare('INSERT INTO reviews (target_id, user_id, rating, comment) VALUES (:t, :u, :r, :c)');
                $q->execute(['t' => $input['target_id'], 'u' => $userId, 'r' => $input['rating'], 'c' => $input['comment']]);
            }
            flash('success', 'Avis enregistré ! Il sera visible après validation par la modération.');
            redirectTo('reviews');
        }

        $targets = $this->targetsWithStats();
        $q = $this->db->prepare(self::REVIEW_SELECT . ' WHERE r.user_id = :u ORDER BY r.updated_at DESC');
        $q->execute(['u' => $userId]);
        $mine = array_map([ReviewModel::class, 'fromArray'], $q->fetchAll());
        $edit = null;
        foreach ($mine as $r) {
            if ($r->getId() === $id) {
                $edit = $r;
            }
        }
        $q = $this->db->query("SELECT COUNT(*) FROM reviews WHERE status = 'approved'");
        $pager = paginate((int) $q->fetchColumn(), 1, self::PER_PAGE);
        $q = $this->db->prepare(self::REVIEW_SELECT . " WHERE r.status = 'approved' ORDER BY r.created_at DESC LIMIT :limit");
        $q->bindValue(':limit', self::PER_PAGE, PDO::PARAM_INT);
        $q->execute();
        $items = array_map([ReviewModel::class, 'fromArray'], $q->fetchAll());

        http_response_code(422);
        $this->renderIndex([
            'targets' => $targets, 'items' => $items, 'mine' => $mine, 'edit' => $edit, 'pager' => $pager,
            'filterTarget' => 0, 'sort' => 'recent', 'ranking' => $this->ranking($targets),
            'errors' => $errors, 'old' => $input,
        ]);
    }

    public function remove(): void
    {
        verifyCsrf();
        $q = $this->db->prepare('DELETE FROM reviews WHERE id = :id AND user_id = :u');
        $q->execute(['id' => positiveInt($_POST['id'] ?? null), 'u' => (int) $_SESSION['user_id']]);
        if ($q->rowCount() === 0) {
            abort(403, 'You can only delete your own reviews.');
        }
        flash('success', 'Avis supprimé.');
        redirectTo('reviews');
    }

    public function report(): void
    {
        verifyCsrf();
        $userId = (int) $_SESSION['user_id'];
        $id = positiveInt($_POST['id'] ?? null);
        $reason = post('reason');
        if (!array_key_exists($reason, ReviewModel::REPORT_REASONS)) {
            $reason = 'other';
        }

        $q = $this->db->prepare(
            "SELECT r.id, r.user_id, u.username, t.name FROM reviews r
             JOIN users u ON u.id = r.user_id JOIN review_targets t ON t.id = r.target_id
             WHERE r.id = :id AND r.status = 'approved'"
        );
        $q->execute(['id' => $id]);
        $review = $q->fetch();
        if (!$review) {
            $this->notFound('Review');
        }

        $back = array_filter(['t' => post('return_t'), 'sort' => post('return_sort'), 'p' => post('return_p')]);

        if ((int) $review['user_id'] === $userId) {
            flash('error', 'Vous ne pouvez pas signaler votre propre avis.');
            redirectTo('reviews', $back);
        }

        $q = $this->db->prepare('SELECT id FROM review_reports WHERE review_id = :r AND user_id = :u');
        $q->execute(['r' => $id, 'u' => $userId]);
        if ($q->fetch()) {
            flash('error', 'Vous avez déjà signalé cet avis.');
            redirectTo('reviews', $back);
        }

        $this->db->prepare('INSERT INTO review_reports (review_id, user_id, reason) VALUES (:r, :u, :reason)')
            ->execute(['r' => $id, 'u' => $userId, 'reason' => $reason]);

        $q = $this->db->prepare('SELECT COUNT(*) FROM review_reports WHERE review_id = :r');
        $q->execute(['r' => $id]);
        $total = (int) $q->fetchColumn();

        if ($total >= ReviewModel::REPORT_THRESHOLD) {
            $this->db->prepare("UPDATE reviews SET status = 'pending', moderated_by = NULL WHERE id = :id AND status = 'approved'")
                ->execute(['id' => $id]);
            Audit::log('review_flagged', 'review', $id, "Review of {$review['username']} on {$review['name']} hidden after $total reports");
        }

        flash('success', 'Merci, votre signalement a été transmis à la modération.');
        redirectTo('reviews', $back);
    }
}
