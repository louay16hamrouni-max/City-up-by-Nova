<?php
declare(strict_types=1);

final class InvoiceService
{
    private const SELECT =
        'SELECT i.*, p.description, p.reference, p.purpose, p.source, p.card_label, p.discount
         FROM invoices i JOIN payments p ON p.id = i.payment_id';

    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnexion();
    }

    public function issue(PaymentModel $payment, string $customerName, string $customerEmail): int
    {
        $rate = (float) config('finance.vat.' . $payment->getPurpose(), 0.0);
        $total = $payment->getAmount();
        $ht = $rate > 0 ? round($total / (1 + $rate / 100), 3) : $total;
        $vat = round($total - $ht, 3);
        $number = 'CU-' . date('Y') . '-' . str_pad((string) $payment->getId(), 6, '0', STR_PAD_LEFT);
        $this->db->prepare(
            'INSERT INTO invoices (payment_id, user_id, number, customer_name, customer_email, subtotal_ht, vat_rate, vat_amount, total)
             VALUES (:p, :u, :n, :cn, :ce, :ht, :r, :v, :t)'
        )->execute([
            'p' => $payment->getId(), 'u' => $payment->getUserId(), 'n' => $number,
            'cn' => $customerName, 'ce' => $customerEmail, 'ht' => $ht, 'r' => $rate, 'v' => $vat, 't' => $total,
        ]);
        return (int) $this->db->lastInsertId();
    }

    public function find(int $id): ?InvoiceModel
    {
        $q = $this->db->prepare(self::SELECT . ' WHERE i.id = :id LIMIT 1');
        $q->execute(['id' => $id]);
        $row = $q->fetch();
        return $row ? InvoiceModel::fromArray($row) : null;
    }

    public function voidFor(int $paymentId): void
    {
        $this->db->prepare("UPDATE invoices SET status = 'void' WHERE payment_id = :p")->execute(['p' => $paymentId]);
    }

    public function listAll(string $search, string $status, int $limit, int $offset): array
    {
        [$where, $params] = $this->filters($search, $status);
        $q = $this->db->prepare(self::SELECT . $where . ' ORDER BY i.id DESC LIMIT :l OFFSET :o');
        foreach ($params as $k => $v) {
            $q->bindValue(':' . $k, $v);
        }
        $q->bindValue(':l', $limit, PDO::PARAM_INT);
        $q->bindValue(':o', $offset, PDO::PARAM_INT);
        $q->execute();
        return array_map([InvoiceModel::class, 'fromArray'], $q->fetchAll());
    }

    public function countAll(string $search, string $status): int
    {
        [$where, $params] = $this->filters($search, $status);
        $q = $this->db->prepare('SELECT COUNT(*) FROM invoices i JOIN payments p ON p.id = i.payment_id' . $where);
        $q->execute($params);
        return (int) $q->fetchColumn();
    }

    private function filters(string $search, string $status): array
    {
        $where = [];
        $params = [];
        if ($search !== '') {
            $where[] = '(i.number LIKE :s1 OR i.customer_name LIKE :s2 OR i.customer_email LIKE :s3)';
            $params['s1'] = $params['s2'] = $params['s3'] = '%' . $search . '%';
        }
        if (in_array($status, ['issued', 'void'], true)) {
            $where[] = 'i.status = :st';
            $params['st'] = $status;
        }
        return [$where ? ' WHERE ' . implode(' AND ', $where) : '', $params];
    }
}
