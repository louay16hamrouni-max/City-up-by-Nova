<?php
declare(strict_types=1);

final class PaymentService
{
    private const CASHBACK_PURPOSES = ['taxi', 'private_car', 'hotel', 'experience'];

    private const SELECT =
        'SELECT p.*, u.username, i.id AS invoice_id, i.number AS invoice_number
         FROM payments p
         JOIN users u ON u.id = p.user_id
         LEFT JOIN invoices i ON i.payment_id = p.id';

    private PDO $db;
    private WalletService $wallets;
    private PaymentMethodService $cards;
    private InvoiceService $invoices;
    private PromoService $promos;

    public function __construct()
    {
        $this->db = Database::getConnexion();
        $this->wallets = new WalletService();
        $this->cards = new PaymentMethodService();
        $this->invoices = new InvoiceService();
        $this->promos = new PromoService();
    }

    private function resolvePayer(int $userId, float $amount, PayerInput $payer): array
    {
        if ($amount <= 0.0 || !$payer->isCard()) {
            return ['errors' => [], 'source' => 'wallet', 'methodId' => null, 'label' => '', 'last4' => '', 'newCard' => false];
        }
        if ($payer->source === 'saved') {
            $card = $this->cards->find($payer->methodId, $userId);
            if (!$card) {
                return ['errors' => ['Please choose one of your saved cards.']];
            }
            if ($card->isExpired()) {
                return ['errors' => ['The card ' . $card->label() . ' has expired. Choose another card.']];
            }
            $cvv = PaymentMethodService::validateCvv($payer->savedCvv, $card->getBrand());
            if ($cvv !== null) {
                return ['errors' => [$cvv]];
            }
            return ['errors' => [], 'source' => 'card', 'methodId' => $card->getId(), 'label' => $card->label(), 'last4' => $card->getLast4(), 'newCard' => false];
        }
        [$expiryError, ] = PaymentMethodService::validateExpiry($payer->expiry);
        $brand = PaymentMethodService::detectBrand($payer->number);
        $errors = Validator::collect(
            PaymentMethodService::validateNumber($payer->number),
            PaymentMethodService::validateHolder($payer->holder),
            $expiryError,
            PaymentMethodService::validateCvv($payer->newCvv, $brand)
        );
        if ($errors) {
            return ['errors' => $errors];
        }
        $name = PaymentMethodModel::BRANDS[$brand][0];
        return ['errors' => [], 'source' => 'card', 'methodId' => null, 'label' => $name . ' •••• ' . substr($payer->number, -4), 'last4' => substr($payer->number, -4), 'newCard' => true];
    }

    private function newReference(): string
    {
        do {
            $ref = PaymentGateway::reference();
            $q = $this->db->prepare('SELECT 1 FROM payments WHERE reference = :r');
            $q->execute(['r' => $ref]);
        } while ($q->fetch());
        return $ref;
    }

    private function byIdem(int $userId, string $idem): ?PaymentModel
    {
        if ($idem === '') {
            return null;
        }
        $q = $this->db->prepare(self::SELECT . ' WHERE p.user_id = :u AND p.idem_key = :k LIMIT 1');
        $q->execute(['u' => $userId, 'k' => $idem]);
        $row = $q->fetch();
        return $row ? PaymentModel::fromArray($row) : null;
    }

    public function pay(int $userId, string $purpose, string $description, float $subtotal, float $discount, PayerInput $payer, ?callable $after = null, array $opts = []): array
    {
        $existing = $this->byIdem($userId, $payer->idem);
        if ($existing !== null) {
            return ['ok' => true, 'errors' => [], 'payment' => $existing, 'notice' => '', 'duplicate' => true];
        }

        $subtotal = round($subtotal, 3);
        $discount = round(min(max($discount, 0.0), $subtotal), 3);
        $amount = round($subtotal - $discount, 3);

        $promo = null;
        $promoOff = 0.0;
        if ($payer->promo !== '' && $purpose !== 'topup') {
            $check = $this->promos->evaluate($payer->promo, $userId, $purpose, $amount);
            if (!$check['ok']) {
                return ['ok' => false, 'errors' => [$check['message']], 'payment' => null, 'notice' => ''];
            }
            $promo = $check['promo'];
            $promoOff = $check['off'];
            $discount = round($discount + $promoOff, 3);
            $amount = round($subtotal - $discount, 3);
        }

        $q = $this->db->prepare('SELECT username, email FROM users WHERE id = :id');
        $q->execute(['id' => $userId]);
        $user = $q->fetch();
        if (!$user) {
            return ['ok' => false, 'errors' => ['Account not found.'], 'payment' => null, 'notice' => ''];
        }

        $subs = new SubscriptionService();
        $pack = $subs->activePack($userId);
        $wallet = $this->wallets->forUser($userId);

        if ($purpose === 'topup' && $payer->source === 'wallet') {
            return ['ok' => false, 'errors' => ['A top-up must be paid with a bank card.'], 'payment' => null, 'notice' => ''];
        }

        $resolved = $this->resolvePayer($userId, $amount, $payer);
        if ($resolved['errors']) {
            return ['ok' => false, 'errors' => $resolved['errors'], 'payment' => null, 'notice' => ''];
        }
        if ($resolved['source'] === 'wallet' && $amount > 0 && !$wallet->canCover($amount)) {
            return ['ok' => false, 'errors' => ['Your City Wallet balance (' . money($wallet->getBalance()) . ') does not cover ' . money($amount) . '. Top up your wallet or pay by card.'], 'payment' => null, 'notice' => ''];
        }

        $blocked = PaymentGuard::check($this->db, $userId, $amount, $resolved['source'], $purpose, $pack);
        if ($blocked !== null) {
            Audit::log('payment_blocked', 'user', $userId, $purpose . ' · ' . money($amount) . ' · ' . $blocked);
            return ['ok' => false, 'errors' => [$blocked], 'payment' => null, 'notice' => ''];
        }

        if ($resolved['source'] === 'card') {
            [$approved, $reason] = PaymentGateway::authorize($resolved['last4'], $amount);
            if (!$approved) {
                $this->db->prepare(
                    "INSERT INTO payments (user_id, method_id, reference, purpose, description, source, card_label, subtotal, discount, amount, status, failure_reason)
                     VALUES (:u, :m, :ref, :pu, :d, 'card', :cl, :st, :di, :a, 'failed', :fr)"
                )->execute([
                    'u' => $userId, 'm' => $resolved['methodId'], 'ref' => $this->newReference(), 'pu' => $purpose,
                    'd' => mb_substr($description, 0, 220), 'cl' => $resolved['label'], 'st' => $subtotal, 'di' => $discount,
                    'a' => $amount, 'fr' => $reason,
                ]);
                Audit::log('payment_failed', 'payment', (int) $this->db->lastInsertId(), $purpose . ' · ' . money($amount) . ' · ' . $reason);
                return ['ok' => false, 'errors' => ['Payment declined: ' . $reason], 'payment' => null, 'notice' => ''];
            }
        }

        $cashback = 0.0;
        $points = 0;
        if (in_array($purpose, self::CASHBACK_PURPOSES, true)) {
            $level = Loyalty::forPoints($wallet->getPoints());
            $cashback = round($amount * ($pack->getCashbackPercent() + $level['bonus']) / 100, 3);
        }
        if ($purpose !== 'topup') {
            $points = (int) floor($amount) * $pack->getPointsMultiplier();
        }

        $this->db->beginTransaction();
        try {
            $locked = $this->wallets->lockForUser($userId);
            if ($resolved['source'] === 'wallet' && $amount > 0 && !$locked->canCover($amount)) {
                $this->db->rollBack();
                return ['ok' => false, 'errors' => ['Your City Wallet balance changed and no longer covers this payment.'], 'payment' => null, 'notice' => ''];
            }
            $this->db->prepare(
                "INSERT INTO payments (user_id, method_id, reference, purpose, description, source, card_label, subtotal, discount, amount, cashback, points_earned,
                   promo_code, idem_key, sub_mode, sub_months, status)
                 VALUES (:u, :m, :ref, :pu, :d, :s, :cl, :st, :di, :a, :cb, :pt, :pc, :ik, :sm, :smo, 'paid')"
            )->execute([
                'u' => $userId, 'm' => $resolved['methodId'], 'ref' => $this->newReference(), 'pu' => $purpose,
                'd' => mb_substr($description, 0, 220), 's' => $resolved['source'], 'cl' => $resolved['label'],
                'st' => $subtotal, 'di' => $discount, 'a' => $amount, 'cb' => $cashback, 'pt' => $points,
                'pc' => $promo ? $promo->getCode() : '', 'ik' => $payer->idem !== '' ? $payer->idem : null,
                'sm' => $opts['sub_mode'] ?? null, 'smo' => $opts['sub_months'] ?? null,
            ]);
            $paymentId = (int) $this->db->lastInsertId();
            if ($promo !== null) {
                $this->promos->redeem($promo, $userId, $paymentId, $promoOff);
            }

            if ($purpose === 'topup') {
                $this->wallets->move($locked, 'credit', 'topup', $amount, 'Top-up by ' . $resolved['label'], $paymentId);
            } elseif ($resolved['source'] === 'wallet' && $amount > 0) {
                $this->wallets->move($locked, 'debit', 'payment', $amount, $description, $paymentId);
            }
            if ($cashback > 0) {
                $this->wallets->move($locked, 'credit', 'cashback', $cashback, 'Cashback on ' . $description, $paymentId);
            }
            $this->wallets->addPoints($locked, $points);

            if ($after !== null) {
                $subscriptionId = $after($paymentId);
                if ($subscriptionId) {
                    $this->db->prepare('UPDATE payments SET subscription_id = :s WHERE id = :id')->execute(['s' => $subscriptionId, 'id' => $paymentId]);
                }
            }

            $payment = $this->find($paymentId);
            $this->invoices->issue($payment, (string) $user['username'], (string) $user['email']);
            $this->db->commit();
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            $duplicate = $this->byIdem($userId, $payer->idem);
            if ($duplicate !== null) {
                return ['ok' => true, 'errors' => [], 'payment' => $duplicate, 'notice' => '', 'duplicate' => true];
            }
            if ($promo !== null && str_contains($e->getMessage(), 'uq_promo_user')) {
                return ['ok' => false, 'errors' => ['You have already used this promo code.'], 'payment' => null, 'notice' => ''];
            }
            error_log('[CityUp] Payment error: ' . $e->getMessage());
            return ['ok' => false, 'errors' => ['The payment could not be completed. Nothing was charged. Please try again.'], 'payment' => null, 'notice' => ''];
        }

        $notice = '';
        if ($resolved['newCard'] && $payer->save) {
            [$cardErrors] = $this->cards->add($userId, $payer->number, $payer->holder, $payer->expiry, $pack->getMaxCards());
            $notice = $cardErrors ? 'Your card was not saved: ' . $cardErrors[0] : 'Your card was saved for next time.';
        }
        Audit::log('payment_' . $purpose, 'payment', $paymentId, money($amount) . ' · ' . $resolved['source']);
        return ['ok' => true, 'errors' => [], 'payment' => $this->find($paymentId), 'notice' => $notice];
    }

    private function reverseSubscription(PaymentModel $payment): void
    {
        $id = $payment->getSubscriptionId();
        $months = $payment->getSubMonths();
        if ($payment->getSubMode() === 'renew' && $months > 0) {
            $this->db->prepare(
                'UPDATE user_subscriptions SET ends_at = DATE_SUB(ends_at, INTERVAL :m MONTH), duration_months = GREATEST(1, CAST(duration_months AS SIGNED) - :m2),
                   price_paid = GREATEST(0, price_paid - :p) WHERE id = :id'
            )->execute(['m' => $months, 'm2' => $months, 'p' => $payment->getAmount(), 'id' => $id]);
            $this->db->prepare(
                "UPDATE user_subscriptions SET status = 'expired', auto_renew = 0, ends_at = GREATEST(starts_at + INTERVAL 1 SECOND, LEAST(ends_at, NOW()))
                 WHERE id = :id AND ends_at <= NOW() AND status <> 'expired'"
            )->execute(['id' => $id]);
            return;
        }
        $this->db->prepare(
            "UPDATE user_subscriptions SET status = 'expired', auto_renew = 0,
               ends_at = GREATEST(NOW(), DATE_ADD(starts_at, INTERVAL 1 SECOND)) WHERE id = :id AND status <> 'expired'"
        )->execute(['id' => $id]);
    }

    public function find(int $id): ?PaymentModel
    {
        $q = $this->db->prepare(self::SELECT . ' WHERE p.id = :id LIMIT 1');
        $q->execute(['id' => $id]);
        $row = $q->fetch();
        return $row ? PaymentModel::fromArray($row) : null;
    }

    private function filters(array $f): array
    {
        $where = [];
        $params = [];
        if (!empty($f['user_id'])) {
            $where[] = 'p.user_id = :uid';
            $params['uid'] = (int) $f['user_id'];
        }
        if (!empty($f['purpose']) && isset(PaymentModel::PURPOSES[$f['purpose']])) {
            $where[] = 'p.purpose = :pu';
            $params['pu'] = $f['purpose'];
        }
        if (!empty($f['status']) && in_array($f['status'], PaymentModel::STATUSES, true)) {
            $where[] = 'p.status = :st';
            $params['st'] = $f['status'];
        }
        if (!empty($f['search'])) {
            $where[] = '(p.reference LIKE :s1 OR p.description LIKE :s2 OR u.username LIKE :s3)';
            $params['s1'] = $params['s2'] = $params['s3'] = '%' . $f['search'] . '%';
        }
        return [$where ? ' WHERE ' . implode(' AND ', $where) : '', $params];
    }

    public function count(array $filters): int
    {
        [$where, $params] = $this->filters($filters);
        $q = $this->db->prepare('SELECT COUNT(*) FROM payments p JOIN users u ON u.id = p.user_id' . $where);
        $q->execute($params);
        return (int) $q->fetchColumn();
    }

    public function search(array $filters, int $limit, int $offset): array
    {
        [$where, $params] = $this->filters($filters);
        $q = $this->db->prepare(self::SELECT . $where . ' ORDER BY p.id DESC LIMIT :l OFFSET :o');
        foreach ($params as $k => $v) {
            $q->bindValue(':' . $k, $v);
        }
        $q->bindValue(':l', $limit, PDO::PARAM_INT);
        $q->bindValue(':o', $offset, PDO::PARAM_INT);
        $q->execute();
        return array_map([PaymentModel::class, 'fromArray'], $q->fetchAll());
    }

    public function totalsFor(int $userId): array
    {
        $q = $this->db->prepare(
            "SELECT COALESCE(SUM(amount), 0) AS spent, COALESCE(SUM(discount), 0) AS saved, COALESCE(SUM(cashback), 0) AS cashback
             FROM payments WHERE user_id = :u AND status = 'paid' AND purpose <> 'topup'"
        );
        $q->execute(['u' => $userId]);
        return array_map('floatval', $q->fetch());
    }

    public function stats(): array
    {
        $row = $this->db->query(
            "SELECT COALESCE(SUM(CASE WHEN status = 'paid' AND purpose <> 'topup' THEN amount END), 0) AS volume,
                    COALESCE(SUM(CASE WHEN status = 'paid' AND purpose = 'subscription' THEN amount END), 0) AS subscriptions,
                    COALESCE(SUM(CASE WHEN status = 'paid' AND purpose = 'topup' THEN amount END), 0) AS topups,
                    COALESCE(SUM(CASE WHEN status = 'refunded' THEN amount END), 0) AS refunded,
                    COALESCE(SUM(status = 'failed'), 0) AS failed,
                    COALESCE(SUM(status = 'paid'), 0) AS paid
             FROM payments"
        )->fetch();
        $mrr = (float) $this->db->query(
            "SELECT COALESCE(SUM(s.price_paid / s.duration_months), 0) FROM user_subscriptions s
             WHERE s.status <> 'expired' AND s.ends_at > NOW() AND s.price_paid > 0"
        )->fetchColumn();
        $subscribers = (int) $this->db->query(
            "SELECT COUNT(DISTINCT s.user_id) FROM user_subscriptions s JOIN subscription_packs p ON p.id = s.pack_id
             WHERE s.status <> 'expired' AND s.ends_at > NOW() AND p.price_monthly > 0"
        )->fetchColumn();
        return array_map('floatval', $row) + ['mrr' => $mrr, 'subscribers' => $subscribers, 'float' => $this->wallets->totalFloat()];
    }

    public function refund(int $paymentId): array
    {
        $this->db->beginTransaction();
        try {
            $q = $this->db->prepare('SELECT * FROM payments WHERE id = :id FOR UPDATE');
            $q->execute(['id' => $paymentId]);
            $row = $q->fetch();
            if (!$row) {
                $this->db->rollBack();
                return [false, 'Payment not found.'];
            }
            $payment = PaymentModel::fromArray($row);
            if ($payment->getStatus() !== 'paid') {
                $this->db->rollBack();
                return [false, 'Only a successful payment can be refunded.'];
            }
            $wallet = $this->wallets->lockForUser($payment->getUserId());
            $amount = $payment->getAmount();

            if ($payment->getPurpose() === 'topup') {
                if (!$wallet->canCover($amount)) {
                    $this->db->rollBack();
                    return [false, 'The customer already spent this top-up: the wallet balance (' . money($wallet->getBalance()) . ') is lower than ' . money($amount) . '.'];
                }
                $this->wallets->move($wallet, 'debit', 'refund', $amount, 'Top-up refunded ' . $payment->getReference(), $paymentId);
            } elseif ($payment->getSource() === 'wallet' && $amount > 0) {
                $this->wallets->move($wallet, 'credit', 'refund', $amount, 'Refund ' . $payment->getReference(), $paymentId);
            }
            if ($payment->getCashback() > 0) {
                $reversal = min($payment->getCashback(), $wallet->getBalance());
                $this->wallets->move($wallet, 'debit', 'refund', $reversal, 'Cashback reversed ' . $payment->getReference(), $paymentId);
            }
            $this->wallets->addPoints($wallet, -$payment->getPointsEarned());

            if ($payment->getSubscriptionId() !== null) {
                $this->reverseSubscription($payment);
            }
            $this->promos->release($paymentId);
            $this->db->prepare("UPDATE payments SET status = 'refunded' WHERE id = :id")->execute(['id' => $paymentId]);
            $this->invoices->voidFor($paymentId);
            $this->db->commit();
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            error_log('[CityUp] Refund error: ' . $e->getMessage());
            return [false, 'The refund could not be completed.'];
        }
        Audit::log('payment_refund', 'payment', $paymentId, $payment->getReference() . ' · ' . money($payment->getAmount()));
        return [true, 'Payment ' . $payment->getReference() . ' refunded.'];
    }
}
