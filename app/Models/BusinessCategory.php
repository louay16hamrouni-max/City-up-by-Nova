<?php
declare(strict_types=1);
final class BusinessCategory {
 private PDO $db;
 public function __construct(){ $this->db=Database::getConnexion(); }
 public function all(): array {return $this->db->query('SELECT c.*, COUNT(b.id) AS total FROM business_categories c LEFT JOIN businesses b ON b.category_id=c.id GROUP BY c.id,c.name,c.description,c.owner_id ORDER BY c.name')->fetchAll();}
 public function one(int $id): ?array {$s=$this->db->prepare('SELECT * FROM business_categories WHERE id=?');$s->execute([$id]);return $s->fetch()?:null;}
 public function create(string $name,string $description): void {$this->db->prepare('INSERT INTO business_categories(name,description) VALUES (?,?)')->execute([$name,$description]);}
 public function update(int $id,string $name,string $description): void {$this->db->prepare('UPDATE business_categories SET name=?,description=? WHERE id=?')->execute([$name,$description,$id]);}
 public function delete(int $id): void {$this->db->prepare('DELETE FROM business_categories WHERE id=?')->execute([$id]);}
}
