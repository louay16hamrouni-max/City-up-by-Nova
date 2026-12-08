<?php
declare(strict_types=1);
final class BusinessMall {
 private PDO $db;
 public function __construct(){ $this->db=Database::getConnexion(); }
 private function run(string $sql,array $args=[]): PDOStatement {$s=$this->db->prepare($sql);$s->execute($args);return $s;}
 public static function isMall(string $category): bool {return (bool)preg_match('/shopping\s*mall|centre\s*commercial|shopping\s*center/i',$category);}
 public function malls(): array {return array_values(array_filter((new Business())->all(),fn($b)=>self::isMall($b['category_name'])));}
 public function links(): array {return array_column($this->run('SELECT business_id,mall_id FROM business_mall_members')->fetchAll(),'mall_id','business_id');}
 public function children(int $id): array {return $this->run("SELECT b.*,c.name category_name FROM business_mall_members m JOIN businesses b ON b.id=m.business_id JOIN business_categories c ON c.id=b.category_id WHERE m.mall_id=? AND b.status='approved' ORDER BY c.name,b.name",[$id])->fetchAll();}
 public function parent(int $id): ?array {return $this->run("SELECT b.* FROM business_mall_members m JOIN businesses b ON b.id=m.mall_id WHERE m.business_id=? AND b.status='approved'",[$id])->fetch()?:null;}
 public function assign(int $id,int $mall): void {
  $this->db->beginTransaction();try{
   $model=new Business();$b=$model->one($id);if(!$b)throw new DomainException('Business not found.');
   if($mall===0){$this->run('DELETE FROM business_mall_members WHERE business_id=?',[$id]);}
   else {$p=$model->one($mall);if(!$p||$id===$mall||!self::isMall($p['category_name'])||self::isMall($b['category_name'])||$this->run('SELECT 1 FROM business_mall_members WHERE mall_id=? LIMIT 1',[$id])->fetchColumn())throw new DomainException('Choose a valid shopping mall and a non-mall business.');$this->run('INSERT INTO business_mall_members(business_id,mall_id) VALUES (?,?) ON DUPLICATE KEY UPDATE mall_id=VALUES(mall_id)',[$id,$mall]);}
   $this->db->commit();
  }catch(Throwable $e){$this->db->rollBack();throw $e;}
 }
 public function seedDemo(): void {
  $this->db->beginTransaction();try{
   $category=function(string $name): int {$this->run('INSERT IGNORE INTO business_categories(name,description) VALUES (?,?)',[$name,'Business directory']);return (int)$this->run('SELECT id FROM business_categories WHERE name=?',[$name])->fetchColumn();};
   $create=function(string $name,string $type,string $description)use($category): int {$id=$this->run('SELECT id FROM businesses WHERE name=? ORDER BY id LIMIT 1',[$name])->fetchColumn();if($id)return (int)$id;$this->run("INSERT INTO businesses(name,address,description,category_id,status) VALUES (?,?,?,?, 'approved')",[$name,'Tunis City (demo directory)',$description,$category($type)]);return (int)$this->db->lastInsertId();};
   $mall=$create('Tunis City','Shopping Mall','Shopping mall directory. Example listings for the CityUp demonstration.');
   $actual=(new Business())->one($mall);if(!self::isMall($actual['category_name']))throw new DomainException('Set the Tunis City category to Shopping Mall first.');
   foreach([['Zara','Fashion boutique'],['Pull & Bear','Fashion boutique'],['Restaurant Demo','Restaurant'],['Café Demo','Café']] as [$name,$type]){$id=$create($name,$type,'Example listing for the CityUp demonstration.');$b=(new Business())->one($id);if(!self::isMall($b['category_name'])&&$id!==$mall&&!$this->run('SELECT 1 FROM business_mall_members WHERE mall_id=? LIMIT 1',[$id])->fetchColumn())$this->run('INSERT IGNORE INTO business_mall_members(business_id,mall_id) VALUES (?,?)',[$id,$mall]);}
   foreach($this->run("SELECT id FROM businesses WHERE name LIKE 'Pathé Tunis City' OR name LIKE 'Pathe Tunis City'")->fetchAll() as $b){$id=(int)$b['id'];if($id!==$mall)$this->run('INSERT IGNORE INTO business_mall_members(business_id,mall_id) VALUES (?,?)',[$id,$mall]);}
   $this->db->commit();
  }catch(Throwable $e){$this->db->rollBack();throw $e;}
 }
}
