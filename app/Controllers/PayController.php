<?php
declare(strict_types=1);

class PayController extends FinanceController
{
    private function type(): string
    {
        $t = post('type', query('type', 'taxi'));
        return isset(ServiceCatalog::TYPES[$t]) ? $t : 'taxi';
    }

    private function collect(string $type): array
    {
        $keys = ['category', 'from', 'to', 'km', 'when', 'hours', 'item', 'guests', 'checkin', 'checkout', 'people', 'date'];
        $in = [];
        foreach ($keys as $k) {
            $in[$k] = post($k);
        }
        return $in;
    }

    private function renderHub(string $type, array $form, array $errors, ?PayerInput $old): void
    {
        $data = $this->payData();
        $this->render('pay', $data + [
            'title' => 'CityUp | Pay & Book', 'currentPage' => 'pay',
            'type' => $type, 'form' => $form, 'errors' => $errors, 'payerOld' => $old,
            'allowWallet' => true, 'amount' => 0.0,
            'discounts' => ['ride' => $data['myPack']->getRideDiscount(), 'hotel' => $data['myPack']->getHotelDiscount()],
        ]);
    }

    public function index(): void
    {
        $this->renderHub($this->type(), [], [], null);
    }

    public function submit(): void
    {
        verifyCsrf();
        $uid = $this->uid();
        $type = $this->type();
        $form = $this->collect($type);
        $payer = PayerInput::fromPost();

        $errors = ServiceCatalog::validate($type, $form);
        if (!$errors) {
            $pack = (new SubscriptionService())->activePack($uid);
            $quote = ServiceCatalog::quote($type, $form, $pack);
            $result = (new PaymentService())->pay($uid, $type, $quote['description'], $quote['subtotal'], $quote['discount'], $payer);
            if ($result['ok'] && !empty($result['duplicate'])) {
                flash('success', 'This payment was already processed. Here is your invoice.');
                redirectTo('invoice', ['id' => $result['payment']->getInvoiceId()]);
            }
            if ($result['ok']) {
                $payment = $result['payment'];
                $msg = ServiceCatalog::TYPES[$type][0] . ' confirmed and paid (' . money($payment->getAmount()) . ').';
                if ($payment->getCashback() > 0) {
                    $msg .= ' ' . money($payment->getCashback()) . ' cashback was added to your wallet.';
                }
                flash('success', $msg);
                if ($result['notice'] !== '') {
                    flash('success', $result['notice']);
                }
                redirectTo('invoice', ['id' => $payment->getInvoiceId()]);
            }
            $errors = $result['errors'];
        }
        $this->renderHub($type, $form, $errors, $payer);
    }

    public function history(): void
    {
        $uid = $this->uid();
        $filters = ['user_id' => $uid, 'purpose' => query('purpose'), 'status' => query('status')];
        $service = new PaymentService();
        $pager = paginate($service->count($filters), positiveInt($_GET['p'] ?? 1) ?: 1, 8);
        $this->render('payments', [
            'title' => 'CityUp | My payments', 'currentPage' => 'pay',
            'payments' => $service->search($filters, $pager['perPage'], $pager['offset']), 'pager' => $pager,
            'purpose' => $filters['purpose'], 'status' => $filters['status'], 'totals' => $service->totalsFor($uid),
        ]);
    }

    public function invoice(): void
    {
        $invoice = (new InvoiceService())->find(positiveInt($_GET['id'] ?? null));
        if (!$invoice || ($invoice->getUserId() !== $this->uid() && !hasRole('admin'))) {
            $this->notFound('Invoice');
        }
        $this->render('invoice', ['title' => 'CityUp | Invoice ' . $invoice->getNumber(), 'currentPage' => 'pay', 'invoice' => $invoice]);
    }

    public function promoCheck(): void
    {
        header('Content-Type: application/json; charset=utf-8');
        $promos = new PromoService();
        if ($promos->throttled()) {
            http_response_code(429);
            echo json_encode(['ok' => false, 'message' => 'Too many attempts. Please wait a minute.']);
            exit;
        }
        $purpose = query('purpose');
        $amountRaw = query('amount');
        if (!isset(PaymentModel::PURPOSES[$purpose]) || !is_numeric($amountRaw) || (float) $amountRaw < 0) {
            echo json_encode(['ok' => false, 'message' => 'Nothing to discount yet.']);
            exit;
        }
        $result = $promos->evaluate(query('code'), $this->uid(), $purpose, (float) $amountRaw);
        echo json_encode(['ok' => $result['ok'], 'message' => $result['message'], 'off' => $result['off']]);
        exit;
    }

    public function exportMine(): void
    {
        $rows = [];
        foreach ((new PaymentService())->search(['user_id' => $this->uid()], 5000, 0) as $p) {
            $rows[] = [
                $p->getCreatedAt(), $p->getReference(), $p->purposeLabel(), $p->getDescription(), $p->sourceLabel(),
                number_format($p->getAmount(), 3, '.', ''), number_format($p->getDiscount(), 3, '.', ''),
                number_format($p->getCashback(), 3, '.', ''), $p->getStatus(), $p->getInvoiceNumber(),
            ];
        }
        CsvExport::send('my-cityup-payments-' . date('Ymd') . '.csv',
            ['Date', 'Reference', 'Type', 'Details', 'Method', 'Amount', 'Discount', 'Cashback', 'Status', 'Invoice'], $rows);
    }
}
