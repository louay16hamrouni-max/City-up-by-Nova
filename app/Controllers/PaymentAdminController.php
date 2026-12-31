<?php
declare(strict_types=1);

class PaymentAdminController extends Controller
{
    private PaymentService $payments;

    public function __construct()
    {
        $this->payments = new PaymentService();
    }

    private function page(string $view, array $data = []): void
    {
        $this->render($view, $data + ['title' => 'CityUp | Payments', 'currentPage' => 'payments-admin'], true);
    }

    public function index(): void
    {
        $filters = ['purpose' => query('purpose'), 'status' => query('status'), 'search' => query('q')];
        $pager = paginate($this->payments->count($filters), positiveInt($_GET['p'] ?? 1) ?: 1);
        $this->page('payments_admin', [
            'items' => $this->payments->search($filters, $pager['perPage'], $pager['offset']), 'pager' => $pager,
            'purpose' => $filters['purpose'], 'status' => $filters['status'], 'search' => $filters['search'],
            'stats' => $this->payments->stats(),
        ]);
    }

    public function refund(): void
    {
        verifyCsrf();
        [$ok, $message] = $this->payments->refund(positiveInt($_POST['id'] ?? null));
        flash($ok ? 'success' : 'error', $message);
        redirectTo('payments-admin');
    }

    public function invoices(): void
    {
        $service = new InvoiceService();
        $search = query('q');
        $status = query('status');
        $pager = paginate($service->countAll($search, $status), positiveInt($_GET['p'] ?? 1) ?: 1);
        $items = $service->listAll($search, $status, $pager['perPage'], $pager['offset']);
        $this->page('invoices_admin', compact('items', 'pager', 'search', 'status') + ['currentPage' => 'invoices-admin']);
    }

    public function stats(): void
    {
        $stats = new FinanceStats();
        $days = $stats->revenueByDay();
        $this->page('finance_stats', [
            'title' => 'CityUp | Finance analytics', 'currentPage' => 'finance-stats',
            'days' => $days, 'maxDay' => max(1.0, ...array_column($days, 'total')),
            'purposes' => $stats->byPurpose(), 'mix' => $stats->packMix(), 'spenders' => $stats->topSpenders(),
            'expiring' => $stats->expiringSoon(), 'risk' => $stats->risk(), 'kpi' => $this->payments->stats(),
        ]);
    }

    public function export(): void
    {
        $filters = ['purpose' => query('purpose'), 'status' => query('status'), 'search' => query('q')];
        $rows = [];
        foreach ($this->payments->search($filters, 5000, 0) as $p) {
            $rows[] = [
                $p->getCreatedAt(), $p->getReference(), $p->getUsername(), $p->purposeLabel(), $p->getDescription(), $p->sourceLabel(),
                number_format($p->getSubtotal(), 3, '.', ''), number_format($p->getDiscount(), 3, '.', ''), number_format($p->getAmount(), 3, '.', ''),
                number_format($p->getCashback(), 3, '.', ''), $p->getPromoCode(), $p->getStatus(), $p->getInvoiceNumber(),
            ];
        }
        Audit::log('payments_export', 'payment', 0, count($rows) . ' rows');
        CsvExport::send('cityup-payments-' . date('Ymd') . '.csv',
            ['Date', 'Reference', 'Member', 'Type', 'Details', 'Method', 'Subtotal', 'Discount', 'Amount', 'Cashback', 'Promo', 'Status', 'Invoice'], $rows);
    }
}
