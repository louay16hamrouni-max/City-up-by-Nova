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
 public function create(array $v): void {$this->db->prepare('INSERT INTO businesses(name,address,description,category_id,status) VALUES (?,?,?,?,?)')->execute($v);}
 public function update(int $id,array $v): void {$v[]=$id;$this->db->prepare('UPDATE businesses SET name=?,address=?,description=?,category_id=?,status=? WHERE id=?')->execute($v);}
 public function delete(int $id): void {$this->db->prepare('DELETE FROM businesses WHERE id=?')->execute([$id]);}
 public function stats(): array {return $this->db->query('SELECT status,COUNT(*) AS total FROM businesses GROUP BY status')->fetchAll();}
}
