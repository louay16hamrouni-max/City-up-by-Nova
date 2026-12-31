<?php
declare(strict_types=1);

class PromoAdminController extends Controller
{
    private PromoService $promos;

    public function __construct()
    {
        $this->promos = new PromoService();
    }

    private function page(string $view, array $data = []): void
    {
        $this->render($view, $data + ['title' => 'CityUp | Promo codes', 'currentPage' => 'promos-admin'], true);
    }

    private function readForm(): array
    {
        return [
            'code' => PromoService::normalize(post('code')), 'label' => post('label'),
            'discount_type' => post('discount_type', 'percent'), 'value' => post('value'),
            'min_amount' => post('min_amount', '0'), 'max_uses' => post('max_uses', '0'),
            'applies_to' => post('applies_to', 'all'), 'starts_at' => post('starts_at'), 'ends_at' => post('ends_at'),
            'is_active' => isset($_POST['is_active']) ? '1' : '',
        ];
    }

    private function fromModel(PromoModel $p): array
    {
        return [
            'code' => $p->getCode(), 'label' => $p->getLabel(), 'discount_type' => $p->getDiscountType(),
            'value' => rtrim(rtrim(number_format($p->getValue(), 3, '.', ''), '0'), '.'),
            'min_amount' => rtrim(rtrim(number_format($p->getMinAmount(), 3, '.', ''), '0'), '.') ?: '0',
            'max_uses' => (string) $p->getMaxUses(), 'applies_to' => $p->getAppliesTo(),
            'starts_at' => $p->getStartsAt() ? str_replace(' ', 'T', substr($p->getStartsAt(), 0, 16)) : '',
            'ends_at' => $p->getEndsAt() ? str_replace(' ', 'T', substr($p->getEndsAt(), 0, 16)) : '',
            'is_active' => $p->isActive() ? '1' : '',
        ];
    }

    public function index(): void
    {
        $search = query('q');
        $state = query('state');
        $list = $this->promos->all($search, $state);
        $this->page('promos_admin', compact('list', 'search', 'state'));
    }

    public function create(): void
    {
        $errors = [];
        $old = [
            'code' => '', 'label' => '', 'discount_type' => 'percent', 'value' => '', 'min_amount' => '0', 'max_uses' => '0',
            'applies_to' => 'all', 'starts_at' => '', 'ends_at' => '', 'is_active' => '1',
        ];
        if (isPost()) {
            verifyCsrf();
            $old = $this->readForm();
            $errors = $this->promos->validate($old, 0);
            if (!$errors) {
                $id = $this->promos->create($old);
                Audit::log('promo_create', 'promo', $id, $old['code'] . ' · ' . $old['value'] . ($old['discount_type'] === 'percent' ? '%' : ' TND'));
                flash('success', 'Promo code ' . $old['code'] . ' created.');
                redirectTo('promos-admin');
            }
        }
        $this->page('promo_form', ['mode' => 'create', 'errors' => $errors, 'old' => $old, 'editedId' => 0]);
    }

    public function edit(): void
    {
        $id = positiveInt($_GET['id'] ?? $_POST['id'] ?? null);
        $promo = $this->promos->find($id);
        if (!$promo) {
            $this->notFound('Promo code');
        }
        $errors = [];
        $old = $this->fromModel($promo);
        if (isPost()) {
            verifyCsrf();
            $old = $this->readForm();
            $errors = $this->promos->validate($old, $id);
            if (!$errors && $promo->getUsedCount() > 0 && $old['code'] !== $promo->getCode()) {
                $errors[] = 'This code was already used: it cannot be renamed. Create a new code instead.';
            }
            if (!$errors) {
                $this->promos->update($id, $old);
                Audit::log('promo_update', 'promo', $id, $old['code']);
                flash('success', 'Promo code ' . $old['code'] . ' updated.');
                redirectTo('promos-admin');
            }
        }
        $this->page('promo_form', ['mode' => 'edit', 'errors' => $errors, 'old' => $old, 'editedId' => $id, 'used' => $promo->getUsedCount()]);
    }

    public function toggle(): void
    {
        verifyCsrf();
        $promo = $this->promos->find(positiveInt($_POST['id'] ?? null));
        if (!$promo) {
            $this->notFound('Promo code');
        }
        $this->promos->setActive($promo->getId(), !$promo->isActive());
        Audit::log($promo->isActive() ? 'promo_archive' : 'promo_activate', 'promo', $promo->getId(), $promo->getCode());
        flash('success', 'Promo code ' . $promo->getCode() . ' is now ' . ($promo->isActive() ? 'archived' : 'active') . '.');
        redirectTo('promos-admin');
    }

    public function delete(): void
    {
        verifyCsrf();
        $promo = $this->promos->find(positiveInt($_POST['id'] ?? null));
        if (!$promo) {
            $this->notFound('Promo code');
        }
        if ($promo->getUsedCount() > 0) {
            flash('error', $promo->getCode() . ' was already used and cannot be deleted. Archive it instead.');
        } else {
            $this->promos->delete($promo->getId());
            Audit::log('promo_delete', 'promo', $promo->getId(), $promo->getCode());
            flash('success', 'Promo code ' . $promo->getCode() . ' deleted.');
        }
        redirectTo('promos-admin');
    }
}
