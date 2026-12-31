<?php
declare(strict_types=1);

class ReviewAdminController extends Controller
{
    private const PER_PAGE = 8;

    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnexion();
    }

    private function page(string $view, array $data = []): void
    {
        $this->render($view, $data + ['title' => 'CityUp | Modération des avis', 'currentPage' => 'moderation'], true);
    }

    public function index(): void
    {
        $status = query('status');
        if (!in_array($status, [...ReviewModel::STATUSES, 'reported', 'flagged'], true)) {
            $status = '';
        }
        $filterTarget = positiveInt($_GET['t'] ?? null);
        $search = query('q');

        $where = [];
        $params = [];
        if ($status === 'reported') {
            $where[] = 'EXISTS (SELECT 1 FROM review_reports rr WHERE rr.review_id = r.id)';
        } elseif ($status === 'flagged') {
            $where[] = 'f.review_id IS NOT NULL';
        } elseif ($status !== '') {
            $where[] = 'r.status = :status';
            $params['status'] = $status;
        }
        if ($filterTarget) {
            $where[] = 'r.target_id = :t';
            $params['t'] = $filterTarget;
        }
        if ($search !== '') {
            $where[] = '(r.comment LIKE :s1 OR u.username LIKE :s2 OR t.name LIKE :s3)';
            $params['s1'] = $params['s2'] = $params['s3'] = '%' . $search . '%';
        }
        $clause = $where ? ' WHERE ' . implode(' AND ', $where) : '';
        $from = ' FROM reviews r JOIN users u ON u.id = r.user_id JOIN review_targets t ON t.id = r.target_id'
            . ' LEFT JOIN review_flags f ON f.review_id = r.id LEFT JOIN review_photos ph ON ph.review_id = r.id LEFT JOIN review_replies rp ON rp.review_id = r.id LEFT JOIN users ru ON ru.id = rp.user_id';

        $q = $this->db->prepare('SELECT COUNT(*)' . $from . $clause);
        $q->execute($params);
        $pager = paginate((int) $q->fetchColumn(), positiveInt($_GET['p'] ?? 1) ?: 1, self::PER_PAGE);

        $q = $this->db->prepare(
            'SELECT r.*, u.username AS author_name, t.name AS target_name, t.type AS target_type,
                    (SELECT COUNT(*) FROM review_reports rr WHERE rr.review_id = r.id) AS report_count,
                    (SELECT COUNT(*) FROM review_votes v WHERE v.review_id = r.id AND v.value = 1) AS votes_up,
                    (SELECT COUNT(*) FROM review_votes v WHERE v.review_id = r.id AND v.value = -1) AS votes_down,
                    (SELECT COUNT(*) FROM reviews a WHERE a.user_id = r.user_id AND a.status = \'approved\') AS author_approved,
                    (SELECT COUNT(*) FROM reviews a WHERE a.user_id = r.user_id AND a.status = \'rejected\') AS author_rejected,
                    f.reasons AS flag_reasons, rp.content AS reply_content, ru.username AS reply_author, rp.updated_at AS reply_date, ph.filename AS photo'
            . $from . $clause . ' ORDER BY (r.status = \'pending\') DESC, (f.review_id IS NOT NULL) DESC, report_count DESC, r.created_at DESC LIMIT :limit OFFSET :offset'
        );
        foreach ($params as $k => $v) {
            $q->bindValue(':' . $k, $v, is_int($v) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
        $q->bindValue(':limit', $pager['perPage'], PDO::PARAM_INT);
        $q->bindValue(':offset', $pager['offset'], PDO::PARAM_INT);
        $q->execute();
        $items = array_map([ReviewModel::class, 'fromArray'], $q->fetchAll());

        $counts = ['pending' => 0, 'approved' => 0, 'rejected' => 0];
        foreach ($this->db->query('SELECT status, COUNT(*) AS n FROM reviews GROUP BY status')->fetchAll() as $row) {
            $counts[$row['status']] = (int) $row['n'];
        }
        $counts['total'] = array_sum($counts);
        $counts['reported'] = (int) $this->db->query('SELECT COUNT(DISTINCT review_id) FROM review_reports')->fetchColumn();
        $counts['flagged'] = (int) $this->db->query('SELECT COUNT(*) FROM review_flags')->fetchColumn();

        $rules = new ReviewRules($this->db);
        $distribution = $rules->distribution();
        $contributors = $rules->topContributors();

        $rows = $this->db->query(
            "SELECT t.id, t.name, t.type, t.created_at, COUNT(r.id) AS review_count, COALESCE(AVG(r.rating), 0) AS average_rating
             FROM review_targets t LEFT JOIN reviews r ON r.target_id = t.id AND r.status = 'approved'
             GROUP BY t.id, t.name, t.type, t.created_at ORDER BY t.name"
        )->fetchAll();
        $targets = array_map([TargetModel::class, 'fromArray'], $rows);

        $this->page('moderation', compact('items', 'counts', 'targets', 'pager', 'status', 'filterTarget', 'search', 'distribution', 'contributors'));
    }

    public function moderate(): void
    {
        verifyCsrf();
        $id = positiveInt($_POST['id'] ?? null);
        $action = post('action');
        $q = $this->db->prepare('SELECT r.id, u.username, t.name, ph.filename AS photo FROM reviews r JOIN users u ON u.id = r.user_id JOIN review_targets t ON t.id = r.target_id LEFT JOIN review_photos ph ON ph.review_id = r.id WHERE r.id = :id');
        $q->execute(['id' => $id]);
        $review = $q->fetch();
        if (!$review) {
            abort(404, 'Avis introuvable.');
        }

        if ($action === 'remove_photo') {
            if (!$review['photo']) {
                flash('error', 'Cet avis n\'a pas de photo.');
            } else {
                $this->db->prepare('DELETE FROM review_photos WHERE review_id = :id')->execute(['id' => $id]);
                ReviewRules::deletePhotoFile((string) $review['photo']);
                Audit::log('review_photo_delete', 'review', $id, "Photo of {$review['username']} on {$review['name']}");
                flash('success', 'Photo retirée, le texte de l\'avis est conservé.');
            }
        } elseif ($action === 'delete') {
            $this->db->prepare('DELETE FROM reviews WHERE id = :id')->execute(['id' => $id]);
            ReviewRules::deletePhotoFile($review['photo'] ? (string) $review['photo'] : null);
            Audit::log('review_delete', 'review', $id, "Review of {$review['username']} on {$review['name']}");
            flash('success', 'Avis supprimé.');
        } elseif (in_array($action, ['approved', 'rejected'], true)) {
            $q = $this->db->prepare('UPDATE reviews SET status = :s, moderated_by = :m WHERE id = :id');
            $q->execute(['s' => $action, 'm' => (int) $_SESSION['user_id'], 'id' => $id]);
            $this->db->prepare('DELETE FROM review_reports WHERE review_id = :id')->execute(['id' => $id]);
            $this->db->prepare('DELETE FROM review_flags WHERE review_id = :id')->execute(['id' => $id]);
            if ($action === 'rejected') {
                $this->db->prepare('DELETE FROM review_replies WHERE review_id = :id')->execute(['id' => $id]);
            }
            Audit::log('review_' . $action, 'review', $id, "Review of {$review['username']} on {$review['name']}");
            flash('success', $action === 'approved' ? 'Avis approuvé et publié.' : 'Avis refusé.');
        } else {
            abort(400, 'Action de modération inconnue.');
        }
        redirectTo('moderation', array_filter(['status' => post('return_status'), 'p' => post('return_p')]));
    }

    public function reply(): void
    {
        verifyCsrf();
        $id = positiveInt($_POST['id'] ?? null);
        $action = post('action', 'save');
        $content = post('content');
        $back = array_filter(['status' => post('return_status'), 'p' => post('return_p')]);

        $q = $this->db->prepare('SELECT r.id, r.status, u.username, t.name FROM reviews r JOIN users u ON u.id = r.user_id JOIN review_targets t ON t.id = r.target_id WHERE r.id = :id');
        $q->execute(['id' => $id]);
        $review = $q->fetch();
        if (!$review) {
            abort(404, 'Avis introuvable.');
        }

        if ($action === 'delete') {
            $this->db->prepare('DELETE FROM review_replies WHERE review_id = :id')->execute(['id' => $id]);
            Audit::log('reply_delete', 'review', $id, "Reply to {$review['username']} on {$review['name']}");
            flash('success', 'Réponse supprimée.');
            redirectTo('moderation', $back);
        }
        if ($action !== 'save') {
            abort(400, 'Action inconnue.');
        }
        if ($review['status'] !== 'approved') {
            flash('error', 'On ne peut répondre qu\'à un avis approuvé.');
            redirectTo('moderation', $back);
        }
        $error = ReviewRules::checkText($content, 'La réponse', ReviewRules::REPLY_MIN, ReviewRules::REPLY_MAX);
        if ($error !== null) {
            flash('error', $error);
            redirectTo('moderation', $back);
        }

        $q = $this->db->prepare(
            'INSERT INTO review_replies (review_id, user_id, content) VALUES (:r, :u, :c)
             ON DUPLICATE KEY UPDATE content = VALUES(content), user_id = VALUES(user_id)'
        );
        $q->execute(['r' => $id, 'u' => (int) $_SESSION['user_id'], 'c' => $content]);
        Audit::log('reply_save', 'review', $id, "Reply to {$review['username']} on {$review['name']}");
        flash('success', 'Réponse officielle publiée.');
        redirectTo('moderation', $back);
    }

    private function validateTarget(string $name, string $type, int $exceptId): array
    {
        $errors = Validator::collect(
            ReviewRules::checkText($name, 'Le nom', 2, 90),
            in_array($type, array_keys(TargetModel::TYPES), true) ? null : 'Type de destination invalide.'
        );
        if (!$errors) {
            $q = $this->db->prepare('SELECT id FROM review_targets WHERE name = :n AND type = :t AND id <> :id');
            $q->execute(['n' => $name, 't' => $type, 'id' => $exceptId]);
            if ($q->fetch()) {
                $errors[] = 'Cette destination existe déjà.';
            }
        }
        return $errors;
    }

    public function targetAdd(): void
    {
        verifyCsrf();
        $name = post('name');
        $type = post('type');
        $errors = $this->validateTarget($name, $type, 0);
        if ($errors) {
            flash('error', $errors[0]);
            redirectTo('moderation');
        }
        $q = $this->db->prepare('INSERT INTO review_targets (name, type, created_by) VALUES (:n, :t, :u)');
        $q->execute(['n' => $name, 't' => $type, 'u' => (int) $_SESSION['user_id']]);
        Audit::log('target_create', 'target', (int) $this->db->lastInsertId(), "$name ($type)");
        flash('success', 'Destination « ' . $name . ' » ajoutée.');
        redirectTo('moderation');
    }

    public function targetEdit(): void
    {
        $id = positiveInt($_GET['id'] ?? $_POST['id'] ?? null);
        $q = $this->db->prepare('SELECT * FROM review_targets WHERE id = :id');
        $q->execute(['id' => $id]);
        $row = $q->fetch();
        if (!$row) {
            abort(404, 'Destination introuvable.');
        }
        $errors = [];
        if (isPost()) {
            verifyCsrf();
            $row['name'] = post('name');
            $row['type'] = post('type');
            $errors = $this->validateTarget($row['name'], $row['type'], $id);
            if (!$errors) {
                $q = $this->db->prepare('UPDATE review_targets SET name = :n, type = :t WHERE id = :id');
                $q->execute(['n' => $row['name'], 't' => $row['type'], 'id' => $id]);
                Audit::log('target_update', 'target', $id, $row['name'] . ' (' . $row['type'] . ')');
                flash('success', 'Destination modifiée.');
                redirectTo('moderation');
            }
        }
        $target = TargetModel::fromArray($row);
        $this->page('target_edit', compact('target', 'errors'));
    }

    public function targetDelete(): void
    {
        verifyCsrf();
        $id = positiveInt($_POST['id'] ?? null);
        $q = $this->db->prepare('SELECT name FROM review_targets WHERE id = :id');
        $q->execute(['id' => $id]);
        $name = $q->fetchColumn();
        if ($name === false) {
            abort(404, 'Destination introuvable.');
        }
        $q = $this->db->prepare('SELECT ph.filename FROM review_photos ph JOIN reviews r ON r.id = ph.review_id WHERE r.target_id = :id');
        $q->execute(['id' => $id]);
        $photos = $q->fetchAll(PDO::FETCH_COLUMN);
        $this->db->prepare('DELETE FROM review_targets WHERE id = :id')->execute(['id' => $id]);
        foreach ($photos as $photo) {
            ReviewRules::deletePhotoFile((string) $photo);
        }
        Audit::log('target_delete', 'target', $id, (string) $name);
        flash('success', 'Destination « ' . $name . ' » et ses avis supprimés.');
        redirectTo('moderation');
    }
}
