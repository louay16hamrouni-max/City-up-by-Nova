<?php
declare(strict_types=1);
final class BusinessRegistration {
 private PDO $db;
 public function __construct(){ $this->db=Database::getConnexion(); }
 public function exists(int $user,int $business): bool {$s=$this->db->prepare('SELECT 1 FROM business_registrations WHERE user_id=? AND business_id=?');$s->execute([$user,$business]);return (bool)$s->fetchColumn();}
 public function join(int $user,int $business): void {
  $this->db->beginTransaction();
  try {
   $s=$this->db->prepare('SELECT status FROM businesses WHERE id=? FOR UPDATE');$s->execute([$business]);
   if($s->fetchColumn()!=='approved')throw new DomainException('This business is not available for registration.');
   if(!$this->exists($user,$business))$this->db->prepare('INSERT INTO business_registrations(user_id,business_id) VALUES (?,?)')->execute([$user,$business]);
   $this->db->commit();
  }catch(Throwable $e){if($this->db->inTransaction())$this->db->rollBack();throw $e;}
 }
 public function cancel(int $user,int $business): void {$this->db->prepare('DELETE FROM business_registrations WHERE user_id=? AND business_id=?')->execute([$user,$business]);}
 public function forUser(int $user): array {$s=$this->db->prepare('SELECT r.*,b.name,b.address,b.status,c.name AS category_name FROM business_registrations r JOIN businesses b ON b.id=r.business_id JOIN business_categories c ON c.id=b.category_id WHERE r.user_id=? ORDER BY r.id DESC');$s->execute([$user]);return $s->fetchAll();}
 public function all(): array {return $this->db->query('SELECT r.*,b.name,u.username,u.email FROM business_registrations r JOIN businesses b ON b.id=r.business_id JOIN users u ON u.id=r.user_id ORDER BY r.id DESC')->fetchAll();}
}
