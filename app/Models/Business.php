<?php
declare(strict_types=1);
final class Business {
 private PDO $db;
 public function __construct(){ $this->db=Database::getConnexion(); }
 public function all(bool $public=false,string $q='',int $category=0): array {
  $sql='SELECT b.*,c.name AS category_name FROM businesses b INNER JOIN business_categories c ON b.category_id=c.id WHERE 1=1';$args=[];
  if($public)$sql.=" AND b.status='approved'";
  if($q!==''){$sql.=' AND (b.name LIKE ? OR b.address LIKE ? OR c.name LIKE ?)';$args=array_fill(0,3,'%'.$q.'%');}
  if($category>0){$sql.=' AND b.category_id=?';$args[]=$category;}
  $s=$this->db->prepare($sql.' ORDER BY b.name,b.id');$s->execute($args);return $s->fetchAll();
 }
 public function one(int $id): ?array {$s=$this->db->prepare('SELECT b.*,c.name AS category_name FROM businesses b INNER JOIN business_categories c ON b.category_id=c.id WHERE b.id=?');$s->execute([$id]);return $s->fetch()?:null;}
 public function create(array $v,array|false|null $photo=null): int {
  $this->db->beginTransaction();try {
   $this->db->prepare('INSERT INTO businesses(name,address,description,category_id,status) VALUES (?,?,?,?,?)')->execute($v);
   $id=(int)$this->db->lastInsertId();BusinessPhoto::apply($this->db,$id,$photo);$this->db->commit();return $id;
  }catch(Throwable $e){if($this->db->inTransaction())$this->db->rollBack();throw $e;}
 }
 public function update(int $id,array $v,array|false|null $photo=null): void {
  $this->db->beginTransaction();try {
   $v[]=$id;$this->db->prepare('UPDATE businesses SET name=?,address=?,description=?,category_id=?,status=? WHERE id=?')->execute($v);
   BusinessPhoto::apply($this->db,$id,$photo);$this->db->commit();
  }catch(Throwable $e){if($this->db->inTransaction())$this->db->rollBack();throw $e;}
 }
 public function delete(int $id): void {
  $this->db->beginTransaction();
  try {
   $s=$this->db->prepare('SELECT id FROM businesses WHERE id=? FOR UPDATE');$s->execute([$id]);if(!$s->fetchColumn())throw new DomainException('Business not found.');
   $s=$this->db->prepare('SELECT id FROM business_bookings WHERE business_id=? LIMIT 1');$s->execute([$id]);if($s->fetchColumn())throw new DomainException('Cannot delete a business with reservation history.');
   $this->db->prepare('DELETE FROM businesses WHERE id=?')->execute([$id]);$this->db->commit();
  }catch(Throwable $e){if($this->db->inTransaction())$this->db->rollBack();throw $e;}
 }
 public function stats(): array {return $this->db->query('SELECT status,COUNT(*) AS total FROM businesses GROUP BY status')->fetchAll();}
}
