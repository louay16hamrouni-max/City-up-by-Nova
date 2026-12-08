<?php
final class BusinessMenu {
 private PDO $db;
 public function __construct(){ $this->db=Database::getConnexion(); }
 private function run(string $sql,array $args=[]): PDOStatement {$s=$this->db->prepare($sql);$s->execute($args);return $s;}
 public function products(int $id,bool $all=false): array {return $this->run('SELECT id,name,price,available,photo IS NOT NULL AS has_photo FROM business_menu_products WHERE business_id=?'.($all?'':' AND available=1').' ORDER BY id',[$id])->fetchAll();}
 public function save(int $id,array $p,array $file): void {
  $name=trim(is_string($p['name']??null)?$p['name']:'');$price=$p['price']??null;$pid=(int)($p['product_id']??0);
  if($name===''||strlen($name)>100||!is_string($price)||!preg_match('/^\d{1,4}(?:\.\d{1,3})?$/D',$price))throw new DomainException('Invalid product name or price.');
  $photo=BusinessPhoto::validate($file,isset($p['remove_photo']));$args=[$name,(int)round((float)$price*1000),isset($p['available'])?1:0];
  if($pid){if(!$this->run('SELECT id FROM business_menu_products WHERE id=? AND business_id=?',[$pid,$id])->fetchColumn())throw new DomainException('Product not found.');$this->run('UPDATE business_menu_products SET name=?,price=?,available=? WHERE id=? AND business_id=?',[...$args,$pid,$id]);}
  else {$this->run('INSERT INTO business_menu_products(name,price,available,business_id) VALUES (?,?,?,?)',[...$args,$id]);$pid=(int)$this->db->lastInsertId();}
  if($photo!==null)$this->run('UPDATE business_menu_products SET mime=?,photo=? WHERE id=? AND business_id=?',[$photo===false?null:$photo[0],$photo===false?null:$photo[1],$pid,$id]);
 }
 public function delete(int $id,int $pid): void {$this->run('DELETE FROM business_menu_products WHERE business_id=? AND id=?',[$id,$pid]);}
 public function seed(int $id): void {foreach(['Express'=>2500,'Café au lait'=>3500,'Latte'=>5000,'Jus frais'=>6000,'Pizza'=>15000,'Croissant'=>3000,'Chocolat au lait'=>5000] as $name=>$price)$this->run('INSERT IGNORE INTO business_menu_products(business_id,name,price) VALUES (?,?,?)',[$id,$name,$price]);}
 public function initializeCitrus(array $business): void {
  if(strtolower(trim($business['name']))!=='citrus')return;
  $id=(int)$business['id'];
  $this->db->beginTransaction();
  try {
   $this->run('SELECT id FROM businesses WHERE id=? FOR UPDATE',[$id]);
   $marked=$this->run('SELECT business_id FROM business_menu_initialized WHERE business_id=?',[$id])->fetchColumn();
   if(!$marked){
    if(!$this->run('SELECT id FROM business_menu_products WHERE business_id=? LIMIT 1',[$id])->fetchColumn())$this->seed($id);
    $this->run('INSERT INTO business_menu_initialized(business_id) VALUES (?)',[$id]);
   }
   $this->db->commit();
  }catch(Throwable $e){$this->db->rollBack();throw $e;}
 }
 public function photo(int $pid,bool $admin): void {$r=$this->run('SELECT p.mime,p.photo FROM business_menu_products p JOIN businesses b ON b.id=p.business_id WHERE p.id=? AND (b.status=\'approved\' OR ?=1)',[$pid,$admin?1:0])->fetch();if(!$r||!in_array($r['mime'],['image/jpeg','image/png','image/webp'],true)){http_response_code(404);return;}header('Content-Type: '.$r['mime']);header('Cache-Control: no-store');echo $r['photo'];}
 public function eligible(int $id,int $user): array {return $this->run("SELECT id,slot FROM business_bookings WHERE business_id=? AND user_id=? AND reservation_type='table' AND status='confirmed' AND slot>? ORDER BY slot",[$id,$user,BusinessAdvanced::now()->format('Y-m-d H:i:s')])->fetchAll();}
 public function order(int $id,int $user,array $qty,int $booking): int {
  $this->db->beginTransaction();try{
   if($this->run('SELECT status FROM businesses WHERE id=? FOR UPDATE',[$id])->fetchColumn()!=='approved'||(new BusinessAdvanced())->settings($id)['reservation_type']!=='table')throw new DomainException('Menu unavailable.');
   if($booking&&!$this->run("SELECT id FROM business_bookings WHERE id=? AND business_id=? AND user_id=? AND status='confirmed' AND reservation_type='table' AND slot>? FOR UPDATE",[$booking,$id,$user,BusinessAdvanced::now()->format('Y-m-d H:i:s')])->fetchColumn())throw new DomainException('Choose a valid confirmed reservation.');
   $items=[];$total=0;foreach($qty as $pid=>$n){$n=filter_var($n,FILTER_VALIDATE_INT,['options'=>['min_range'=>0,'max_range'=>50]]);if($n===false)throw new DomainException('Invalid quantity.');if(!$n)continue;$p=$this->run('SELECT name,price FROM business_menu_products WHERE id=? AND business_id=? AND available=1 FOR UPDATE',[(int)$pid,$id])->fetch();if(!$p)throw new DomainException('A product is unavailable.');$items[]=[$p['name'],$p['price'],$n];$total+=(int)$p['price']*$n;}
   if(!$items||count($items)>50||$total>2147483647)throw new DomainException('Choose valid products.');
   $this->run('INSERT INTO business_food_orders(business_id,user_id,booking_id,total) VALUES (?,?,?,?)',[$id,$user,$booking?:null,$total]);$oid=(int)$this->db->lastInsertId();foreach($items as $item)$this->run('INSERT INTO business_food_items(order_id,name,price,quantity) VALUES (?,?,?,?)',[$oid,...$item]);$this->db->commit();return $oid;
  }catch(Throwable $e){$this->db->rollBack();throw $e;}
 }
 public function orders(int $id,?int $user=null): array {$rows=$this->run('SELECT o.*,u.username,r.slot,r.status AS booking_status FROM business_food_orders o JOIN users u ON u.id=o.user_id LEFT JOIN business_bookings r ON r.id=o.booking_id WHERE o.business_id=?'.($user===null?'':' AND o.user_id=?').' ORDER BY o.id DESC',$user===null?[$id]:[$id,$user])->fetchAll();foreach($rows as &$r)$r['items']=$this->run('SELECT name,price,quantity FROM business_food_items WHERE order_id=?',[$r['id']])->fetchAll();return $rows;}
 public function status(int $id,int $oid,string $next): void {$r=$this->run('SELECT status FROM business_food_orders WHERE id=? AND business_id=?',[$oid,$id])->fetchColumn();$allowed=['pending'=>['preparing','cancelled'],'preparing'=>['ready','cancelled'],'ready'=>['completed']];if(!in_array($next,$allowed[$r]??[],true))throw new DomainException('Invalid status transition.');$this->run('UPDATE business_food_orders SET status=? WHERE id=? AND business_id=? AND status=?',[$next,$oid,$id,$r]);}
}
