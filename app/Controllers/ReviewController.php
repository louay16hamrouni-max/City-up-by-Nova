<?php
declare(strict_types=1);

class ReviewController extends Controller
{
    private const MIN_VOTES_FOR_RANKING = 3;
    private const PER_PAGE = 6;
    private const SORTS = ['recent', 'best', 'worst', 'useful'];

    private PDO $db;
    private ReviewRules $rules;

    public function __construct()
    {
        $this->db = Database::getConnexion();
        $this->rules = new ReviewRules($this->db);
    }

    private const REVIEW_SELECT =
        "SELECT r.*, u.username AS author_name, t.name AS target_name, t.type AS target_type,
                (SELECT COUNT(*) FROM review_votes v WHERE v.review_id = r.id AND v.value = 1) AS votes_up,
                (SELECT COUNT(*) FROM review_votes v WHERE v.review_id = r.id AND v.value = -1) AS votes_down,
                (SELECT COUNT(*) FROM reviews a WHERE a.user_id = r.user_id AND a.status = 'approved') AS author_approved,
                (SELECT COUNT(*) FROM reviews a WHERE a.user_id = r.user_id AND a.status = 'rejected') AS author_rejected,
                rp.content AS reply_content, ru.username AS reply_author, rp.updated_at AS reply_date,
                f.reasons AS flag_reasons, ph.filename AS photo
         FROM reviews r
         JOIN users u ON u.id = r.user_id
         JOIN review_targets t ON t.id = r.target_id
         LEFT JOIN review_replies rp ON rp.review_id = r.id
         LEFT JOIN users ru ON ru.id = rp.user_id
         LEFT JOIN review_flags f ON f.review_id = r.id
         LEFT JOIN review_photos ph ON ph.review_id = r.id";

    private function targetsWithStats(): array
    {
        $rows = $this->db->query(
            "SELECT t.id, t.name, t.type, t.created_at,
                    COUNT(r.id) AS review_count,
                    COALESCE(AVG(r.rating), 0) AS average_rating,
                    COALESCE(AVG(CASE WHEN r.created_at >= DATE_SUB(NOW(), INTERVAL " . ReviewRules::TREND_DAYS . " DAY) THEN r.rating END), 0) AS recent_average,
                    COUNT(CASE WHEN r.created_at >= DATE_SUB(NOW(), INTERVAL " . ReviewRules::TREND_DAYS . " DAY) THEN 1 END) AS recent_count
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

    private function myReviews(int $userId): array
    {
        $q = $this->db->prepare(self::REVIEW_SELECT . ' WHERE r.user_id = :u ORDER BY r.updated_at DESC');
        $q->execute(['u' => $userId]);
        return array_map([ReviewModel::class, 'fromArray'], $q->fetchAll());
    }

    public function index(): void
    {
        $targets = $this->targetsWithStats();
        $filterTarget = positiveInt($_GET['t'] ?? null);
        $sort = query('sort', 'recent');
        if (!in_array($sort, self::SORTS, true)) {
            $sort = 'recent';
        }

        $where = " WHERE r.status = 'approved'" . ($filterTarget ? ' AND r.target_id = :t' : '');
        $params = $filterTarget ? ['t' => $filterTarget] : [];
        $q = $this->db->prepare('SELECT COUNT(*) FROM reviews r' . $where);
        $q->execute($params);
        $pager = paginate((int) $q->fetchColumn(), positiveInt($_GET['p'] ?? 1) ?: 1, self::PER_PAGE);

        $order = [
            'recent' => 'r.created_at DESC',
            'best'   => 'r.rating DESC, r.created_at DESC',
            'worst'  => 'r.rating ASC, r.created_at DESC',
            'useful' => '(votes_up - votes_down) DESC, votes_up DESC, r.created_at DESC',
        ][$sort];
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
            $mine = $this->myReviews((int) $_SESSION['user_id']);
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

    private function idsOf(array $items): array
    {
        return array_map(static fn(ReviewModel $r): int => $r->getId(), $items);
    }

    private function reportedIds(array $items): array
    {
        if (!AuthController::isAuthenticated() || !$items) {
            return [];
        }
        $ids = $this->idsOf($items);
        $marks = implode(',', array_fill(0, count($ids), '?'));
        $q = $this->db->prepare('SELECT review_id FROM review_reports WHERE user_id = ? AND review_id IN (' . $marks . ')');
        $q->execute(array_merge([(int) $_SESSION['user_id']], $ids));
        return array_map('intval', $q->fetchAll(PDO::FETCH_COLUMN));
    }

    private function myVotes(array $items): array
    {
        if (!AuthController::isAuthenticated() || !$items) {
            return [];
        }
        $ids = $this->idsOf($items);
        $marks = implode(',', array_fill(0, count($ids), '?'));
        $q = $this->db->prepare('SELECT review_id, value FROM review_votes WHERE user_id = ? AND review_id IN (' . $marks . ')');
        $q->execute(array_merge([(int) $_SESSION['user_id']], $ids));
        $votes = [];
        foreach ($q->fetchAll() as $row) {
            $votes[(int) $row['review_id']] = (int) $row['value'];
        }
        return $votes;
    }

    private function renderIndex(array $data): void
    {
        $data['reported'] = $this->reportedIds($data['items'] ?? []);
        $data['votes'] = $this->myVotes($data['items'] ?? []);
        $data['reputation'] = AuthController::isAuthenticated() ? $this->rules->reputation((int) $_SESSION['user_id']) : null;
        $data['distribution'] = $this->rules->distribution((int) ($data['filterTarget'] ?? 0));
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
            'identity'  => post('identity') === '' ? 'name' : post('identity'),
        ];

        $errors = array_merge(
            Validator::collect(ReviewRules::checkRating($input['rating'])),
            ReviewRules::checkComment($input['comment'])
        );
        if (!in_array($input['identity'], ['name', 'anonymous'], true)) {
            $errors[] = 'Choisissez comment publier votre avis : sous votre nom ou en anonyme.';
        }
        $anonymous = $input['identity'] === 'anonymous' ? 1 : 0;

        $photoFile = $_FILES['photo'] ?? null;
        $newPhoto = ReviewRules::hasUpload($photoFile);
        if ($newPhoto) {
            $photoError = ReviewRules::checkPhoto($photoFile);
            if ($photoError !== null) {
                $errors[] = $photoError;
            }
        }
        $removePhoto = !$newPhoto && post('remove_photo') === '1';

        $reputation = $this->rules->reputation($userId);

        $existing = null;
        if ($id) {
            $q = $this->db->prepare('SELECT * FROM reviews WHERE id = :id AND user_id = :u');
            $q->execute(['id' => $id, 'u' => $userId]);
            $existing = $q->fetch();
            if (!$existing) {
                abort(403, 'Vous ne pouvez modifier que vos propres avis.');
            }
            $input['target_id'] = (int) $existing['target_id'];
        } else {
            if ($reputation['level'] === 'blocked') {
                $errors[] = 'Votre score de confiance (' . $reputation['score'] . ') est trop bas : trop d\'avis refusés. Vous ne pouvez plus publier de nouvel avis.';
            }
            if ($this->rules->recentCount($userId) >= ReviewRules::FLOOD_MAX) {
                $errors[] = 'Limite atteinte : ' . ReviewRules::FLOOD_MAX . ' avis maximum par ' . ReviewRules::FLOOD_HOURS . ' h. Réessayez plus tard.';
            }
            $q = $this->db->prepare('SELECT id FROM review_targets WHERE id = :id');
            $q->execute(['id' => $input['target_id']]);
            if (!$q->fetch()) {
                $errors[] = 'Choisissez un commerce, un événement ou un lieu dans la liste.';
            } else {
                $q = $this->db->prepare('SELECT id FROM reviews WHERE user_id = :u AND target_id = :t');
                $q->execute(['u' => $userId, 't' => $input['target_id']]);
                if ($q->fetch()) {
                    $errors[] = 'Vous avez déjà donné votre avis sur cette destination : modifiez votre avis existant.';
                }
            }
        }

        if (!$errors) {
            $spam = ReviewRules::spamReasons($input['comment']);
            $wasHidden = $existing && $existing['status'] !== 'approved';
            $status = ($spam || $wasHidden) ? 'pending' : 'approved';
            $storedPhoto = $newPhoto ? ReviewRules::storePhoto($photoFile) : null;

            if ($existing) {
                $q = $this->db->prepare('UPDATE reviews SET rating = :r, comment = :c, is_anonymous = :a, status = :s, moderated_by = NULL WHERE id = :id AND user_id = :u');
                $q->execute(['r' => $input['rating'], 'c' => $input['comment'], 'a' => $anonymous, 's' => $status, 'id' => $id, 'u' => $userId]);
                foreach (['review_votes', 'review_replies', 'review_flags'] as $table) {
                    $this->db->prepare('DELETE FROM ' . $table . ' WHERE review_id = :id')->execute(['id' => $id]);
                }
                $reviewId = $id;
            } else {
                $q = $this->db->prepare('INSERT INTO reviews (target_id, user_id, rating, comment, is_anonymous, status) VALUES (:t, :u, :r, :c, :a, :s)');
                $q->execute(['t' => $input['target_id'], 'u' => $userId, 'r' => $input['rating'], 'c' => $input['comment'], 'a' => $anonymous, 's' => $status]);
                $reviewId = (int) $this->db->lastInsertId();
            }

            if ($storedPhoto !== null || $removePhoto) {
                $q = $this->db->prepare('SELECT filename FROM review_photos WHERE review_id = :id');
                $q->execute(['id' => $reviewId]);
                $oldPhoto = $q->fetchColumn();
                $this->db->prepare('DELETE FROM review_photos WHERE review_id = :id')->execute(['id' => $reviewId]);
                ReviewRules::deletePhotoFile($oldPhoto === false ? null : (string) $oldPhoto);
            }
            if ($storedPhoto !== null) {
                $this->db->prepare('INSERT INTO review_photos (review_id, filename) VALUES (:id, :f)')
                    ->execute(['id' => $reviewId, 'f' => $storedPhoto]);
            }

            if ($spam) {
                $this->db->prepare('INSERT INTO review_flags (review_id, reasons) VALUES (:id, :reasons)')
                    ->execute(['id' => $reviewId, 'reasons' => implode(', ', $spam)]);
                Audit::log('review_autoflag', 'review', $reviewId, 'Filtre automatique : ' . implode(', ', $spam));
                flash('error', 'Votre avis contient des éléments suspects (' . implode(', ', $spam) . ') : il sera vérifié par la modération.');
            } else {
                flash('success', $wasHidden ? 'Avis modifié : comme il avait été refusé ou masqué, il sera vérifié par la modération avant de réapparaître.' : ($existing ? 'Avis modifié et republié !' : 'Merci ! Votre avis est publié.'));
            }
            redirectTo('reviews');
        }

        $targets = $this->targetsWithStats();
        $mine = $this->myReviews($userId);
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
        $id = positiveInt($_POST['id'] ?? null);
        $userId = (int) $_SESSION['user_id'];
        $q = $this->db->prepare('SELECT ph.filename FROM reviews r LEFT JOIN review_photos ph ON ph.review_id = r.id WHERE r.id = :id AND r.user_id = :u');
        $q->execute(['id' => $id, 'u' => $userId]);
        $photo = $q->fetchColumn();
        $q = $this->db->prepare('DELETE FROM reviews WHERE id = :id AND user_id = :u');
        $q->execute(['id' => $id, 'u' => $userId]);
        if ($q->rowCount() === 0) {
            abort(403, 'Vous ne pouvez supprimer que vos propres avis.');
        }
        ReviewRules::deletePhotoFile($photo ? (string) $photo : null);
        flash('success', 'Avis supprimé.');
        redirectTo('reviews');
    }

    private function backParams(): array
    {
        return array_filter(['t' => post('return_t'), 'sort' => post('return_sort'), 'p' => post('return_p')], static fn(string $v): bool => $v !== '' && $v !== '0');
    }

    private function approvedReview(int $id): array
    {
        $q = $this->db->prepare(
            "SELECT r.id, r.user_id, u.username, t.name FROM reviews r
             JOIN users u ON u.id = r.user_id JOIN review_targets t ON t.id = r.target_id
             WHERE r.id = :id AND r.status = 'approved'"
        );
        $q->execute(['id' => $id]);
        $review = $q->fetch();
        if (!$review) {
            abort(404, 'Avis introuvable ou non publié.');
        }
        return $review;
    }

    public function vote(): void
    {
        verifyCsrf();
        $userId = (int) $_SESSION['user_id'];
        $id = positiveInt($_POST['id'] ?? null);
        $value = ['up' => 1, 'down' => -1][post('value')] ?? 0;
        if ($value === 0) {
            abort(400, 'Vote invalide.');
        }
        $review = $this->approvedReview($id);
        $back = $this->backParams();

        if ((int) $review['user_id'] === $userId) {
            flash('error', 'Vous ne pouvez pas voter pour votre propre avis.');
            redirectTo('reviews', $back);
        }

        $q = $this->db->prepare('SELECT value FROM review_votes WHERE review_id = :r AND user_id = :u');
        $q->execute(['r' => $id, 'u' => $userId]);
        $current = $q->fetchColumn();

        if ($current !== false && (int) $current === $value) {
            $this->db->prepare('DELETE FROM review_votes WHERE review_id = :r AND user_id = :u')->execute(['r' => $id, 'u' => $userId]);
            flash('success', 'Vote retiré.');
        } elseif ($current !== false) {
            $this->db->prepare('UPDATE review_votes SET value = :v WHERE review_id = :r AND user_id = :u')->execute(['v' => $value, 'r' => $id, 'u' => $userId]);
            flash('success', 'Vote modifié.');
        } else {
            $this->db->prepare('INSERT INTO review_votes (review_id, user_id, value) VALUES (:r, :u, :v)')->execute(['r' => $id, 'u' => $userId, 'v' => $value]);
            flash('success', 'Merci pour votre vote !');
        }
        redirectTo('reviews', $back);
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

        $review = $this->approvedReview($id);
        $back = $this->backParams();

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
