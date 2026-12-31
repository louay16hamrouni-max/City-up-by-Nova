<?php
declare(strict_types=1);

class PackAdminController extends Controller
{
    private PackService $packs;

    public function __construct()
    {
        $this->packs = new PackService();
    }

    private function page(string $view, array $data = []): void
    {
        $this->render($view, $data + ['title' => 'CityUp | Premium packs', 'currentPage' => 'packs-admin'], true);
    }

    private function readForm(): array
    {
        return [
            'code' => strtolower(post('code')), 'name' => post('name'), 'tagline' => post('tagline'),
            'tier_rank' => post('tier_rank'), 'price_monthly' => post('price_monthly'), 'cashback_percent' => post('cashback_percent'),
            'ride_discount_percent' => post('ride_discount_percent'), 'hotel_discount_percent' => post('hotel_discount_percent'),
            'points_multiplier' => post('points_multiplier'), 'max_cards' => post('max_cards'), 'topup_limit' => post('topup_limit'), 'daily_limit' => post('daily_limit'),
            'perks' => str_replace("\r", '', post('perks')), 'accent' => post('accent', '#1667e8'), 'icon' => post('icon', 'fa-star'),
            'is_featured' => isset($_POST['is_featured']) ? '1' : '', 'is_active' => isset($_POST['is_active']) ? '1' : '',
        ];
    }

    private function fromModel(SubscriptionPackModel $p): array
    {
        return [
            'code' => $p->getCode(), 'name' => $p->getName(), 'tagline' => $p->getTagline(), 'tier_rank' => (string) $p->getTierRank(),
            'price_monthly' => number_format($p->getPriceMonthly(), 3, '.', ''), 'cashback_percent' => number_format($p->getCashbackPercent(), 1, '.', ''),
            'ride_discount_percent' => (string) $p->getRideDiscount(), 'hotel_discount_percent' => (string) $p->getHotelDiscount(),
            'points_multiplier' => (string) $p->getPointsMultiplier(), 'max_cards' => (string) $p->getMaxCards(),
            'topup_limit' => number_format($p->getTopupLimit(), 3, '.', ''), 'daily_limit' => number_format($p->getDailyLimit(), 3, '.', ''), 'perks' => $p->getPerks(), 'accent' => $p->getAccent(),
            'icon' => $p->getIcon(), 'is_featured' => $p->isFeatured() ? '1' : '', 'is_active' => $p->isActive() ? '1' : '',
        ];
    }

    public function index(): void
    {
        $search = query('q');
        $state = query('state');
        $list = $this->packs->all(false, $search, $state);
        $this->page('packs_admin', compact('list', 'search', 'state'));
    }

    public function create(): void
    {
        $errors = [];
        $old = [
            'code' => '', 'name' => '', 'tagline' => '', 'tier_rank' => '', 'price_monthly' => '', 'cashback_percent' => '0',
            'ride_discount_percent' => '0', 'hotel_discount_percent' => '0', 'points_multiplier' => '1', 'max_cards' => '3',
            'topup_limit' => '500', 'daily_limit' => '1000', 'perks' => '', 'accent' => '#1667e8', 'icon' => 'fa-star', 'is_featured' => '', 'is_active' => '1',
        ];
        if (isPost()) {
            verifyCsrf();
            $old = $this->readForm();
            $errors = $this->packs->validate($old, 0);
            if (!$errors) {
                $id = $this->packs->create($old);
                Audit::log('pack_create', 'pack', $id, $old['name'] . ' · ' . money((float) $old['price_monthly']) . '/month');
                flash('success', 'Pack "' . $old['name'] . '" created.');
                redirectTo('packs-admin');
            }
        }
        $this->page('pack_form', ['mode' => 'create', 'errors' => $errors, 'old' => $old, 'editedId' => 0]);
    }

    public function edit(): void
    {
        $id = positiveInt($_GET['id'] ?? $_POST['id'] ?? null);
        $pack = $this->packs->find($id);
        if (!$pack) {
            $this->notFound('Pack');
        }
        $errors = [];
        $old = $this->fromModel($pack);
        if (isPost()) {
            verifyCsrf();
            $old = $this->readForm();
            $errors = $this->packs->validate($old, $id);
            if (!$errors && $this->packs->isLastFreeBaseline($pack) && ((float) $old['price_monthly'] > 0 || $old['is_active'] === '')) {
                $errors[] = 'This is the last active free pack: it is the baseline every new member gets, so it must stay free and active.';
            }
            if (!$errors) {
                $this->packs->update($id, $old);
                Audit::log('pack_update', 'pack', $id, $old['name']);
                flash('success', 'Pack "' . $old['name'] . '" updated.');
                redirectTo('packs-admin');
            }
        }
        $this->page('pack_form', ['mode' => 'edit', 'errors' => $errors, 'old' => $old, 'editedId' => $id, 'subscribers' => $pack->getSubscriberCount()]);
    }

    public function toggle(): void
    {
        verifyCsrf();
        $pack = $this->packs->find(positiveInt($_POST['id'] ?? null));
        if (!$pack) {
            $this->notFound('Pack');
        }
        if ($pack->isActive() && $this->packs->isLastFreeBaseline($pack)) {
            flash('error', 'This is the last active free pack: it cannot be archived.');
        } else {
            $this->packs->setActive($pack->getId(), !$pack->isActive());
            Audit::log($pack->isActive() ? 'pack_archive' : 'pack_activate', 'pack', $pack->getId(), $pack->getName());
            flash('success', 'Pack "' . $pack->getName() . '" is now ' . ($pack->isActive() ? 'archived' : 'on sale') . '.');
        }
        redirectTo('packs-admin');
    }

    public function delete(): void
    {
        verifyCsrf();
        $pack = $this->packs->find(positiveInt($_POST['id'] ?? null));
        if (!$pack) {
            $this->notFound('Pack');
        }
        if ($this->packs->subscriptionCount($pack->getId()) > 0) {
            flash('error', '"' . $pack->getName() . '" has subscription history and cannot be deleted. Archive it instead.');
        } elseif ($this->packs->isLastFreeBaseline($pack)) {
            flash('error', 'This is the last active free pack: it cannot be deleted.');
        } else {
            $this->packs->delete($pack->getId());
            Audit::log('pack_delete', 'pack', $pack->getId(), $pack->getName());
            flash('success', 'Pack "' . $pack->getName() . '" deleted.');
        }
        redirectTo('packs-admin');
    }
}
