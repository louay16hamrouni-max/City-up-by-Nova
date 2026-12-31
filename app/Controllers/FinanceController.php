<?php
declare(strict_types=1);

abstract class FinanceController extends Controller
{
    protected function uid(): int
    {
        return (int) ($_SESSION['user_id'] ?? 0);
    }

    protected function payData(): array
    {
        $uid = $this->uid();
        return [
            'cards'  => (new PaymentMethodService())->listFor($uid),
            'wallet' => (new WalletService())->forUser($uid),
            'myPack' => (new SubscriptionService())->activePack($uid),
        ];
    }

    protected function months(): int
    {
        $m = positiveInt($_POST['months'] ?? $_GET['months'] ?? 1);
        return isset(PackService::DURATIONS[$m]) ? $m : 1;
    }
}
