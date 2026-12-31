<?php
declare(strict_types=1);

class SubscriptionAdminController extends Controller
{
    private SubscriptionService $subs;
    private PackService $packs;
    private PDO $db;

    public function __construct()
    {
        $this->subs = new SubscriptionService();
        $this->packs = new PackService();
        $this->db = Database::getConnexion();
    }

    private function page(string $view, array $data = []): void
    {
        $this->render($view, $data + ['title' => 'CityUp | Subscriptions', 'currentPage' => 'subs-admin'], true);
    }

    private function members(): array
    {
        return $this->db->query('SELECT id, username, email FROM users ORDER BY username LIMIT 500')->fetchAll();
    }

    private function readForm(): array
    {
        return [
            'user_id' => post('user_id'), 'pack_id' => post('pack_id'), 'months' => post('months', '1'),
            'status' => post('status', 'active'), 'auto_renew' => isset($_POST['auto_renew']) ? '1' : '',
            'ends_at' => post('ends_at'), 'starts_at' => post('starts_at'),
        ];
    }

    public function index(): void
    {
        $this->subs->expireDue();
        $search = query('q');
        $status = query('status');
        $packId = positiveInt($_GET['pack'] ?? null);
        $pager = paginate($this->subs->countAll($search, $status, $packId), positiveInt($_GET['p'] ?? 1) ?: 1);
        $items = $this->subs->listAll($search, $status, $packId, $pager['perPage'], $pager['offset']);
        $packList = $this->packs->all();
        $this->page('subs_admin', compact('items', 'pager', 'search', 'status', 'packId', 'packList'));
    }

    public function create(): void
    {
        $errors = [];
        $old = ['user_id' => '', 'pack_id' => '', 'months' => '1', 'status' => 'active', 'auto_renew' => '', 'ends_at' => '', 'starts_at' => ''];
        if (isPost()) {
            verifyCsrf();
            $old = $this->readForm();
            $errors = $this->subs->validateAdmin($old, 0, true);
            if (!$errors) {
                $id = $this->subs->adminCreate($old);
                Audit::log('subscription_grant', 'subscription', $id, 'user #' . $old['user_id'] . ' · pack #' . $old['pack_id'] . ' · ' . $old['months'] . ' month(s)');
                flash('success', 'Subscription granted.');
                redirectTo('subs-admin');
            }
        }
        $this->page('sub_form', ['mode' => 'create', 'errors' => $errors, 'old' => $old, 'editedId' => 0, 'members' => $this->members(), 'packList' => $this->packs->all()]);
    }

    public function edit(): void
    {
        $id = positiveInt($_GET['id'] ?? $_POST['id'] ?? null);
        $sub = $this->subs->find($id);
        if (!$sub) {
            $this->notFound('Subscription');
        }
        $errors = [];
        $old = [
            'user_id' => (string) $sub->getUserId(), 'pack_id' => (string) $sub->getPackId(), 'months' => (string) $sub->getDurationMonths(),
            'status' => $sub->getStatus(), 'auto_renew' => $sub->isAutoRenew() ? '1' : '',
            'ends_at' => str_replace(' ', 'T', substr($sub->getEndsAt(), 0, 16)), 'starts_at' => str_replace(' ', 'T', $sub->getStartsAt()),
        ];
        if (isPost()) {
            verifyCsrf();
            $old = $this->readForm();
            $old['starts_at'] = str_replace(' ', 'T', $sub->getStartsAt());
            $errors = $this->subs->validateAdmin($old, $id, false);
            if (!$errors) {
                $this->subs->adminUpdate($id, $old);
                Audit::log('subscription_update', 'subscription', $id, $sub->getUsername() . ' · ' . $old['status']);
                flash('success', 'Subscription updated.');
                redirectTo('subs-admin');
            }
        }
        $this->page('sub_form', [
            'mode' => 'edit', 'errors' => $errors, 'old' => $old, 'editedId' => $id, 'sub' => $sub,
            'members' => $this->members(), 'packList' => $this->packs->all(),
        ]);
    }

    public function delete(): void
    {
        verifyCsrf();
        $sub = $this->subs->find(positiveInt($_POST['id'] ?? null));
        if (!$sub) {
            $this->notFound('Subscription');
        }
        $this->subs->adminDelete($sub->getId());
        Audit::log('subscription_delete', 'subscription', $sub->getId(), $sub->getUsername() . ' · ' . $sub->getPackName());
        flash('success', 'Subscription deleted.');
        redirectTo('subs-admin');
    }
}
