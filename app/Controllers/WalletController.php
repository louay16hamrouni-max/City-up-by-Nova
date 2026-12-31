<?php
declare(strict_types=1);

class WalletController extends FinanceController
{
    private WalletService $wallets;
    private PaymentMethodService $cards;

    public function __construct()
    {
        $this->wallets = new WalletService();
        $this->cards = new PaymentMethodService();
    }

    private function renderWallet(array $errors, ?PayerInput $old, string $oldAmount): void
    {
        $uid = $this->uid();
        $wallet = $this->wallets->forUser($uid);
        $pager = paginate($this->wallets->countLedger($wallet->getId()), positiveInt($_GET['p'] ?? 1) ?: 1, 8);
        $this->render('wallet', $this->payData() + [
            'title' => 'CityUp | City Wallet', 'currentPage' => 'wallet',
            'level' => Loyalty::forPoints($wallet->getPoints()),
            'redeemedToday' => $this->wallets->redeemedToday($wallet->getId()),
            'ledger' => $this->wallets->ledger($wallet->getId(), $pager['perPage'], $pager['offset']),
            'pager' => $pager, 'errors' => $errors, 'payerOld' => $old, 'oldAmount' => $oldAmount,
            'allowWallet' => false, 'amount' => 0.0,
        ]);
    }

    public function index(): void
    {
        $this->renderWallet([], null, '');
    }

    public function topup(): void
    {
        verifyCsrf();
        $uid = $this->uid();
        $payer = PayerInput::fromPost();
        $raw = post('amount');
        $pack = (new SubscriptionService())->activePack($uid);
        $min = (float) config('finance.topup_min', 5.0);
        $errors = [];

        if (!preg_match('/^\d{1,5}(\.\d{1,3})?$/D', $raw)) {
            $errors[] = 'Please enter a valid amount.';
        } elseif ((float) $raw < $min) {
            $errors[] = 'The minimum top-up is ' . money($min) . '.';
        } elseif ((float) $raw > $pack->getTopupLimit()) {
            $errors[] = 'Your ' . $pack->getName() . ' pack allows top-ups up to ' . money($pack->getTopupLimit()) . ' at a time. Upgrade for a higher limit.';
        }
        if ($payer->source === 'wallet') {
            $errors[] = 'Please choose a card to top up your wallet.';
        }
        if (!$errors) {
            $amount = round((float) $raw, 3);
            $result = (new PaymentService())->pay($uid, 'topup', 'Wallet top-up', $amount, 0.0, $payer);
            if ($result['ok']) {
                flash('success', money($amount) . ' added to your City Wallet.');
                if ($result['notice'] !== '') {
                    flash('success', $result['notice']);
                }
                redirectTo('wallet');
            }
            $errors = $result['errors'];
        }
        $this->renderWallet($errors, $payer, $raw);
    }

    public function redeem(): void
    {
        verifyCsrf();
        [$ok, $message] = $this->wallets->redeemPoints($this->uid(), post('points'));
        flash($ok ? 'success' : 'error', $message);
        redirectTo('wallet');
    }

    private function cardsPage(array $errors, array $old): void
    {
        $this->render('cards', $this->payData() + [
            'title' => 'CityUp | My cards', 'currentPage' => 'wallet', 'errors' => $errors, 'old' => $old,
        ]);
    }

    public function cards(): void
    {
        $old = ['number' => '', 'holder' => '', 'expiry' => '', 'default' => ''];
        if (!isPost()) {
            $this->cardsPage([], $old);
            return;
        }
        verifyCsrf();
        $uid = $this->uid();
        $number = preg_replace('/[\s-]/', '', post('card_number')) ?? '';
        $old = ['number' => post('card_number'), 'holder' => post('card_holder'), 'expiry' => post('card_expiry'), 'default' => isset($_POST['make_default']) ? '1' : ''];
        $cvv = preg_replace('/\D/', '', post('card_cvv')) ?? '';

        $errors = PaymentMethodService::validateCard($number, $old['holder'], $old['expiry']);
        if (PaymentMethodService::validateNumber($number) === null) {
            $errors = Validator::collect(...array_merge($errors, [PaymentMethodService::validateCvv($cvv, PaymentMethodService::detectBrand($number))]));
        }
        if (!$errors) {
            $pack = (new SubscriptionService())->activePack($uid);
            [$errors] = $this->cards->add($uid, $number, $old['holder'], $old['expiry'], $pack->getMaxCards(), $old['default'] === '1');
        }
        if ($errors) {
            $this->cardsPage($errors, $old);
            return;
        }
        flash('success', 'Card saved. We only keep the last four digits, never the full number or the security code.');
        redirectTo('cards');
    }

    public function edit(): void
    {
        $uid = $this->uid();
        $card = $this->cards->find(positiveInt($_GET['id'] ?? $_POST['id'] ?? null), $uid);
        if (!$card) {
            $this->notFound('Card');
        }
        $errors = [];
        $old = ['holder' => $card->getHolderName(), 'expiry' => $card->expiryLabel()];
        if (isPost()) {
            verifyCsrf();
            $old = ['holder' => post('card_holder'), 'expiry' => post('card_expiry')];
            $errors = $this->cards->update($card->getId(), $uid, $old['holder'], $old['expiry']);
            if (!$errors) {
                flash('success', 'Card details updated.');
                redirectTo('cards');
            }
        }
        $this->render('card_edit', ['title' => 'CityUp | Edit card', 'currentPage' => 'wallet', 'card' => $card, 'errors' => $errors, 'old' => $old]);
    }

    public function makeDefault(): void
    {
        verifyCsrf();
        $ok = $this->cards->setDefault(positiveInt($_POST['id'] ?? null), $this->uid());
        flash($ok ? 'success' : 'error', $ok ? 'Default card updated.' : 'Card not found.');
        redirectTo('cards');
    }

    public function remove(): void
    {
        verifyCsrf();
        $ok = $this->cards->delete(positiveInt($_POST['id'] ?? null), $this->uid());
        flash($ok ? 'success' : 'error', $ok ? 'Card removed.' : 'Card not found.');
        redirectTo('cards');
    }
}
