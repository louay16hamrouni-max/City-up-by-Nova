<?php
declare(strict_types=1);

/** Front-office ownership and moderation rules, separate from admin CRUD. */
final class BusinessOwner
{
    private PDO $db;
    public function __construct() { $this->db = Database::getConnexion(); }
    private function run(string $sql, array $params = []): PDOStatement {
        $stmt = $this->db->prepare($sql); $stmt->execute($params); return $stmt;
    }
    private function transaction(callable $action): void {
        $this->db->beginTransaction();
        try { $action(); $this->db->commit(); }
        catch (Throwable $e) { if ($this->db->inTransaction()) $this->db->rollBack(); throw $e; }
    }
    public function businesses(int $user): array {
        return $this->run('SELECT b.*, c.name AS category_name FROM businesses b JOIN business_categories c ON c.id=b.category_id WHERE b.owner_id=? ORDER BY b.name', [$user])->fetchAll();
    }
    public function categories(int $user): array {
        return $this->run('SELECT c.*, (SELECT COUNT(*) FROM businesses b WHERE b.category_id=c.id) AS total FROM business_categories c WHERE c.owner_id=? ORDER BY c.name', [$user])->fetchAll();
    }
    public function choices(int $user): array {
        return $this->run('SELECT id,name FROM business_categories WHERE owner_id IS NULL OR owner_id=? ORDER BY name', [$user])->fetchAll();
    }
    public function publicCategories(): array {
        return $this->run("SELECT c.id,c.name FROM business_categories c WHERE c.owner_id IS NULL OR EXISTS (SELECT 1 FROM businesses b WHERE b.category_id=c.id AND b.status='approved') ORDER BY c.name")->fetchAll();
    }
    public function findOwned(array $rows, int $id): ?array {
        foreach ($rows as $row) if ((int)$row['id']===$id) return $row;
        return null;
    }
    private function ownedCategory(int $user, int $id): void {
        if (!$this->run('SELECT id FROM business_categories WHERE id=? AND owner_id=? FOR UPDATE', [$id,$user])->fetchColumn()) throw new DomainException('Category not found or not yours.');
    }
    private function ownedBusiness(int $user, int $id): void {
        if (!$this->run('SELECT id FROM businesses WHERE id=? AND owner_id=? FOR UPDATE', [$id,$user])->fetchColumn()) throw new DomainException('Business not found or not yours.');
    }
    public function saveCategory(int $user, int $id, string $name, string $description): void {
        $this->transaction(function () use ($user,$id,$name,$description) {
            if (!$id) { $this->run('INSERT INTO business_categories(name,description,owner_id) VALUES (?,?,?)',[$name,$description,$user]); return; }
            $this->ownedCategory($user,$id);
            if ($this->run('SELECT id FROM businesses WHERE category_id=? AND (owner_id IS NULL OR owner_id<>?) LIMIT 1',[$id,$user])->fetchColumn()) throw new DomainException('A shared category can only be edited by an administrator.');
            $this->run('UPDATE business_categories SET name=?,description=? WHERE id=? AND owner_id=?',[$name,$description,$id,$user]);
        });
    }
    public function deleteCategory(int $user, int $id): void {
        $this->transaction(function () use ($user,$id) {
            $this->ownedCategory($user,$id);
            if ($this->run('SELECT id FROM businesses WHERE category_id=? LIMIT 1',[$id])->fetchColumn()) throw new DomainException('Remove or move the linked businesses first.');
            $this->run('DELETE FROM business_categories WHERE id=? AND owner_id=?',[$id,$user]);
        });
    }
    public function saveBusiness(int $user, int $id, array $values,array|false|null $photo=null): void {
        $this->transaction(function () use ($user,$id,$values,$photo) {
            if ($id) $this->ownedBusiness($user,$id);
            if (!$this->run('SELECT id FROM business_categories WHERE id=? AND (owner_id IS NULL OR owner_id=?) FOR UPDATE',[$values[3],$user])->fetchColumn()) throw new DomainException('Choose one of your categories or a public category.');
            if (!$id) { $this->run("INSERT INTO businesses(name,address,description,category_id,owner_id,status) VALUES (?,?,?,?,?,'pending')",[...$values,$user]); BusinessPhoto::apply($this->db,(int)$this->db->lastInsertId(),$photo); return; }
            if ($this->run("SELECT id FROM business_bookings WHERE business_id=? AND slot>? AND status IN ('confirmed','offered','waiting') LIMIT 1",[$id,BusinessAdvanced::now()->format('Y-m-d H:i:s')])->fetchColumn()) throw new DomainException('Cannot edit a business with active future reservations. Contact an administrator.');
            $this->run("UPDATE businesses SET name=?,address=?,description=?,category_id=?,status='pending' WHERE id=? AND owner_id=?",[...$values,$id,$user]);
            BusinessPhoto::apply($this->db,$id,$photo);
        });
    }
    public function deleteBusiness(int $user, int $id): void {
        $this->transaction(function () use ($user,$id) {
            $this->ownedBusiness($user,$id);
            if ($this->run('SELECT id FROM business_bookings WHERE business_id=? LIMIT 1',[$id])->fetchColumn()) throw new DomainException('Cannot delete a business with reservation history. Contact an administrator.');
            if ($this->run('SELECT business_id FROM business_registrations WHERE business_id=? LIMIT 1',[$id])->fetchColumn()) throw new DomainException('Cannot delete a business with followers. Contact an administrator.');
            $this->run('DELETE FROM businesses WHERE id=? AND owner_id=?',[$id,$user]);
        });
    }
}
