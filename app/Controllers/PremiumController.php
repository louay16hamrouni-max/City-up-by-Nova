<?php
declare(strict_types=1);

class PremiumController extends FinanceController
{
    private PackService $packs;
    private SubscriptionService $subs;

    public function __construct()
    {
        $this->packs = new PackService();
        $this->subs = new SubscriptionService();
    }

    public function index(): void
    {
        $months = $this->months();
        $list = $this->packs->all(true);
        $quotes = [];
        foreach ($list as $pack) {
            $quotes[$pack->getId()] = $this->packs->quote($pack, $months);
        }
        $current = AuthController::isAuthenticated() ? $this->subs->current($this->uid()) : null;
        $this->render('premium', [
            'title' => 'CityUp | Premium packs', 'currentPage' => 'premium',
            'packs' => $list, 'quotes' => $quotes, 'months' => $months, 'current' => $current,
        ]);
    }

    private function renderCheckout(SubscriptionPackModel $pack, int $months, array $errors, ?PayerInput $old, bool $autoRenew): void
    {
        $preview = $this->subs->preview($this->uid(), $pack, $months);
        $this->render('premium_checkout', $this->payData() + [
            'title' => 'CityUp | Checkout', 'currentPage' => 'premium',
            'pack' => $pack, 'months' => $months, 'preview' => $preview, 'errors' => $errors,
            'payerOld' => $old, 'autoRenew' => $autoRenew, 'amount' => $preview['amount'],
        ]);
    }

    public function checkout(): void
    {
        $pack = $this->packs->find(positiveInt($_POST['pack'] ?? $_GET['pack'] ?? null));
        if (!$pack) {
            $this->notFound('Pack');
        }
        $months = $this->months();

        if (!isPost()) {
            $this->renderCheckout($pack, $months, [], null, true);
            return;
        }

        verifyCsrf();
        $payer = PayerInput::fromPost();
        $autoRenew = isset($_POST['auto_renew']);
        $result = $this->subs->purchase($this->uid(), $pack, $months, $payer, $autoRenew);
        if (!$result['ok']) {
            $this->renderCheckout($pack, $months, $result['errors'], $payer, $autoRenew);
            return;
        }
        $payment = $result['payment'];
        if (!empty($result['duplicate'])) {
            flash('success', 'This payment was already processed: your pack is active.');
            redirectTo('my-subscription');
        }
        flash('success', 'Welcome to ' . $pack->getName() . '! Payment ' . $payment->getReference() . ' confirmed, you earned ' . $payment->getPointsEarned() . ' City Points.');
        if ($result['notice'] !== '') {
            flash('success', $result['notice']);
        }
        redirectTo('my-subscription');
    }

    public function mine(): void
    {
        $uid = $this->uid();
        $current = $this->subs->current($uid);
        $wallet = (new WalletService())->forUser($uid);
        $this->render('my_subscription', [
            'title' => 'CityUp | My plan', 'currentPage' => 'premium',
            'current' => $current, 'history' => $this->subs->history($uid),
            'outlook' => $current ? $this->subs->outlook($current, $wallet) : null,
            'myPack' => $this->subs->activePack($uid), 'wallet' => $wallet,
            'level' => Loyalty::forPoints($wallet->getPoints()),
            'totals' => (new PaymentService())->totalsFor($uid),
            'upgrades' => array_values(array_filter(
                $this->packs->all(true),
                static fn(SubscriptionPackModel $p): bool => !$p->isFree()
            )),
        ]);
    }

    private function backWith(bool $ok, string $success, string $failure): never
    {
        flash($ok ? 'success' : 'error', $ok ? $success : $failure);
        SubscriptionService::forgetCache($this->uid());
        redirectTo('my-subscription');
    }

    public function cancel(): void
    {
        verifyCsrf();
        $ok = $this->subs->cancel(positiveInt($_POST['id'] ?? null), $this->uid());
        $this->backWith($ok, 'Your pack will not renew. You keep every benefit until it ends.', 'This subscription cannot be cancelled.');
    }

    public function resume(): void
    {
        verifyCsrf();
        $ok = $this->subs->resume(positiveInt($_POST['id'] ?? null), $this->uid());
        $this->backWith($ok, 'Great, your pack is active again and will renew automatically.', 'This subscription cannot be resumed.');
    }

    public function autoRenew(): void
    {
        verifyCsrf();
        $on = ($_POST['state'] ?? '') === 'on';
        $ok = $this->subs->setAutoRenew(positiveInt($_POST['id'] ?? null), $this->uid(), $on);
        $this->backWith($ok, $on ? 'Auto-renewal from your City Wallet is on.' : 'Auto-renewal is off.', 'Auto-renewal cannot be changed for this subscription.');
    }

    public function remove(): void
    {
        verifyCsrf();
        $ok = $this->subs->deleteHistory(positiveInt($_POST['id'] ?? null), $this->uid());
        $this->backWith($ok, 'The entry was removed from your history.', 'Only past subscriptions can be removed.');
    }
}
