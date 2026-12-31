<?php
declare(strict_types=1);
final class Mobility {
 public const TYPES=['bus'=>'Bus','metro'=>'Metro','train'=>'Train','louage'=>'Louage','taxi'=>'Taxi'];
 public const ICONS=['bus'=>'fa-bus','metro'=>'fa-train-subway','train'=>'fa-train','louage'=>'fa-van-shuttle','taxi'=>'fa-taxi'];
 public const DAYS=['daily'=>'Every day','weekdays'=>'Mon–Fri','weekends'=>'Sat–Sun'];
 public const BOOKING_STATUS=['confirmed','cancelled','completed'];
 public const SEVERITY=['info'=>'Info','warning'=>'Warning','critical'=>'Critical'];
 // Whitelisted tables/columns: identifiers are never taken from user input.
 private const ENT=[
  'transports'=>['table'=>'transports','cols'=>['name','type','operator','status']],
  'routes'=>['table'=>'transport_routes','cols'=>['transport_id','origin','destination','distance_km','duration_min','fare']],
  'schedules'=>['table'=>'transportations','cols'=>['route_id','departure_time','days','capacity']],
  'parkings'=>['table'=>'parkings','cols'=>['name','address','total_spaces','available_spaces','hourly_rate','status']],
  'alerts'=>['table'=>'mobility_alerts','cols'=>['transport_id','title','message','severity','status']],
  'reviews'=>['table'=>'mobility_reviews','cols'=>[]], // delete-only (moderation)
 ];
 private PDO $db;
 public function __construct(){ $this->db=Database::getConnexion(); }
 public static function today(): DateTimeImmutable { return new DateTimeImmutable('today',new DateTimeZone('Africa/Tunis')); }

 // ---------- Front office ----------
 private function routeSelect(): string {
  return "SELECT r.*,t.name AS transport_name,t.type,t.operator,COALESCE(rv.avg_rating,0) AS avg_rating,COALESCE(rv.review_count,0) AS review_count FROM transport_routes r JOIN transports t ON t.id=r.transport_id LEFT JOIN (SELECT route_id,AVG(rating) AS avg_rating,COUNT(*) AS review_count FROM mobility_reviews GROUP BY route_id) rv ON rv.route_id=r.id WHERE t.status='active'";
 }
 private function withDepartures(array $routes): array {
  if(!$routes)return [];
  $ids=array_column($routes,'id');
  $q=$this->db->prepare('SELECT * FROM transportations WHERE route_id IN ('.implode(',',array_fill(0,count($ids),'?')).') ORDER BY departure_time');
  $q->execute($ids);$deps=[];
  foreach($q->fetchAll() as $d)$deps[$d['route_id']][]=$d;
  foreach($routes as &$r)$r['departures']=$deps[$r['id']]??[];
  return $routes;
 }
 public function searchRoutes(string $from,string $to,string $type,string $sort): array {
  $sql=$this->routeSelect();$p=[];
  if($from!==''){$sql.=' AND r.origin LIKE :f';$p['f']='%'.addcslashes($from,'%_\\').'%';}
  if($to!==''){$sql.=' AND r.destination LIKE :t';$p['t']='%'.addcslashes($to,'%_\\').'%';}
  if($type!==''){$sql.=' AND t.type=:ty';$p['ty']=$type;}
  $order=['fare'=>'r.fare ASC','duration'=>'r.duration_min ASC','distance'=>'r.distance_km ASC','rating'=>'avg_rating DESC'][$sort]??'r.fare ASC';
  $q=$this->db->prepare($sql.' ORDER BY '.$order.', r.id');$q->execute($p);
  return $this->withDepartures($q->fetchAll());
 }
 public function routesByIds(array $ids): array {
  $ids=array_values(array_map('intval',$ids));if(!$ids)return [];
  $q=$this->db->prepare($this->routeSelect().' AND r.id IN ('.implode(',',array_fill(0,count($ids),'?')).') ORDER BY r.origin');
  $q->execute($ids);return $this->withDepartures($q->fetchAll());
 }
 public function route(int $id): ?array { return $this->routesByIds([$id])[0]??null; }

 // ----- Favorites -----
 public function favoriteIds(int $userId): array {
  $q=$this->db->prepare('SELECT route_id FROM mobility_favorites WHERE user_id=?');$q->execute([$userId]);
  return array_map('intval',$q->fetchAll(PDO::FETCH_COLUMN));
 }
 /** Toggles a favorite. Returns true if the route is now a favorite. */
 public function toggleFavorite(int $userId,int $routeId): bool {
  if(!$this->exists('routes',$routeId))return false;
  $q=$this->db->prepare('DELETE FROM mobility_favorites WHERE user_id=? AND route_id=?');$q->execute([$userId,$routeId]);
  if($q->rowCount()>0)return false;
  $q=$this->db->prepare('INSERT IGNORE INTO mobility_favorites(user_id,route_id) VALUES(?,?)');$q->execute([$userId,$routeId]);
  return true;
 }
 public function favoriteRoutes(int $userId): array { return $this->routesByIds($this->favoriteIds($userId)); }

 // ----- Reviews -----
 /** A user may review a route only after travelling on it (past or completed, not cancelled). */
 public function canReview(int $userId,int $routeId): bool {
  $q=$this->db->prepare("SELECT COUNT(*) FROM mobility_bookings b JOIN transportations d ON d.id=b.transportation_id WHERE b.user_id=? AND d.route_id=? AND b.status<>'cancelled' AND (b.status='completed' OR b.travel_date<?)");
  $q->execute([$userId,$routeId,self::today()->format('Y-m-d')]);return (int)$q->fetchColumn()>0;
 }
 public function myReview(int $userId,int $routeId): ?array {
  $q=$this->db->prepare('SELECT * FROM mobility_reviews WHERE user_id=? AND route_id=?');$q->execute([$userId,$routeId]);return $q->fetch()?:null;
 }
 public function saveReview(int $userId,int $routeId,int $rating,string $comment): void {
  $q=$this->db->prepare('INSERT INTO mobility_reviews(user_id,route_id,rating,comment) VALUES(?,?,?,?) ON DUPLICATE KEY UPDATE rating=VALUES(rating),comment=VALUES(comment)');
  $q->execute([$userId,$routeId,$rating,$comment]);
 }
 public function reviews(int $routeId): array {
  $q=$this->db->prepare('SELECT v.*,u.username FROM mobility_reviews v JOIN users u ON u.id=v.user_id WHERE v.route_id=? ORDER BY v.updated_at DESC LIMIT 50');
  $q->execute([$routeId]);return $q->fetchAll();
 }
 public function deleteReview(int $id,int $userId): bool {
  $q=$this->db->prepare('DELETE FROM mobility_reviews WHERE id=? AND user_id=?');$q->execute([$id,$userId]);return $q->rowCount()===1;
 }

 // ----- Service alerts -----
 public function activeAlerts(): array {
  return $this->db->query("SELECT a.*,t.name AS transport_name FROM mobility_alerts a LEFT JOIN transports t ON t.id=a.transport_id WHERE a.status='active' ORDER BY FIELD(a.severity,'critical','warning','info'),a.id DESC")->fetchAll();
 }

 public function parkings(string $search,bool $onlyAvailable): array {
  $sql="SELECT * FROM parkings WHERE 1=1";$p=[];
  if($search!==''){$sql.=' AND (name LIKE :s OR address LIKE :s2)';$p['s']=$p['s2']='%'.addcslashes($search,'%_\\').'%';}
  if($onlyAvailable)$sql.=" AND status='open' AND available_spaces>0";
  $q=$this->db->prepare($sql.' ORDER BY name');$q->execute($p);return $q->fetchAll();
 }
 private function dateError(string $date,int $seats): ?string {
  $d=DateTimeImmutable::createFromFormat('!Y-m-d',$date,new DateTimeZone('Africa/Tunis'));
  if(!$d||$d->format('Y-m-d')!==$date||$seats<1||$seats>8)return 'invalid';
  $today=self::today();
  if($d<$today||$d>$today->modify('+90 days'))return 'date';
  return null;
 }
 private function runsOn(string $days,string $date): bool {
  $n=(int)(new DateTimeImmutable($date))->format('N');
  return !(($days==='weekdays'&&$n>5)||($days==='weekends'&&$n<6));
 }
 /** Returns 'ok' or an error code: invalid | date | days | full */
 public function book(int $userId,int $depId,string $date,int $seats): string {
  if($e=$this->dateError($date,$seats))return $e;
  $this->db->beginTransaction();
  try{
   $q=$this->db->prepare('SELECT d.capacity,d.days,d.route_id FROM transportations d WHERE d.id=? FOR UPDATE');
   $q->execute([$depId]);$dep=$q->fetch();
   if(!$dep){$this->db->rollBack();return 'invalid';}
   $q=$this->db->prepare("SELECT r.fare FROM transport_routes r JOIN transports t ON t.id=r.transport_id WHERE r.id=? AND t.status='active'");
   $q->execute([$dep['route_id']]);$fare=$q->fetchColumn();
   if($fare===false){$this->db->rollBack();return 'invalid';}
   if(!$this->runsOn($dep['days'],$date)){$this->db->rollBack();return 'days';}
   if($this->seatsLeft($depId,$date,(int)$dep['capacity'])<$seats){$this->db->rollBack();return 'full';}
   $q=$this->db->prepare("INSERT INTO mobility_bookings(user_id,transportation_id,travel_date,seats,total_price,status) VALUES(?,?,?,?,?,'confirmed')");
   $q->execute([$userId,$depId,$date,$seats,number_format((float)$fare*$seats,3,'.','')]);
   $this->db->commit();return 'ok';
  }catch(Throwable $e){ if($this->db->inTransaction())$this->db->rollBack(); throw $e; }
 }
 /** Edit date/seats of an upcoming confirmed booking. Returns 'ok' or: invalid | date | days | full */
 public function updateBooking(int $id,int $userId,string $date,int $seats): string {
  if($e=$this->dateError($date,$seats))return $e;
  $this->db->beginTransaction();
  try{
   $q=$this->db->prepare("SELECT transportation_id,travel_date,seats FROM mobility_bookings WHERE id=? AND user_id=? AND status='confirmed' AND travel_date>=? FOR UPDATE");
   $q->execute([$id,$userId,self::today()->format('Y-m-d')]);$b=$q->fetch();
   if(!$b){$this->db->rollBack();return 'invalid';}
   $q=$this->db->prepare('SELECT capacity,days,route_id FROM transportations WHERE id=? FOR UPDATE');
   $q->execute([$b['transportation_id']]);$dep=$q->fetch();
   $q=$this->db->prepare('SELECT fare FROM transport_routes WHERE id=?');$q->execute([$dep['route_id']]);$fare=$q->fetchColumn();
   if(!$this->runsOn($dep['days'],$date)){$this->db->rollBack();return 'days';}
   $left=$this->seatsLeft((int)$b['transportation_id'],$date,(int)$dep['capacity'])+($b['travel_date']===$date?(int)$b['seats']:0);
   if($left<$seats){$this->db->rollBack();return 'full';}
   $q=$this->db->prepare('UPDATE mobility_bookings SET travel_date=?,seats=?,total_price=? WHERE id=?');
   $q->execute([$date,$seats,number_format((float)$fare*$seats,3,'.',''),$id]);
   $this->db->commit();return 'ok';
  }catch(Throwable $e){ if($this->db->inTransaction())$this->db->rollBack(); throw $e; }
 }
 /** One booking of this user with all trip details (edit form, ticket). */
 public function booking(int $id,int $userId): ?array {
  $q=$this->db->prepare('SELECT b.*,d.departure_time,d.days,d.route_id,r.origin,r.destination,r.duration_min,r.fare,t.name AS transport_name,t.type,t.operator,u.username FROM mobility_bookings b JOIN transportations d ON d.id=b.transportation_id JOIN transport_routes r ON r.id=d.route_id JOIN transports t ON t.id=r.transport_id JOIN users u ON u.id=b.user_id WHERE b.id=? AND b.user_id=?');
  $q->execute([$id,$userId]);return $q->fetch()?:null;
 }
 public function seatsLeft(int $depId,string $date,int $capacity): int {
  $q=$this->db->prepare("SELECT COALESCE(SUM(seats),0) FROM mobility_bookings WHERE transportation_id=? AND travel_date=? AND status<>'cancelled'");
  $q->execute([$depId,$date]);return $capacity-(int)$q->fetchColumn();
 }
 public function userBookings(int $userId): array {
  $q=$this->db->prepare('SELECT b.*,d.departure_time,r.origin,r.destination,r.duration_min,t.name AS transport_name,t.type FROM mobility_bookings b JOIN transportations d ON d.id=b.transportation_id JOIN transport_routes r ON r.id=d.route_id JOIN transports t ON t.id=r.transport_id WHERE b.user_id=? ORDER BY b.travel_date DESC,d.departure_time DESC');
  $q->execute([$userId]);return $q->fetchAll();
 }
 public function cancelBooking(int $id,int $userId): bool {
  $q=$this->db->prepare("UPDATE mobility_bookings SET status='cancelled' WHERE id=? AND user_id=? AND status='confirmed' AND travel_date>=?");
  $q->execute([$id,$userId,self::today()->format('Y-m-d')]);return $q->rowCount()===1;
 }

 // ---------- Back office ----------
 /** Entities that can be created/edited. */
 public static function entities(): array { return array_keys(array_filter(self::ENT,fn($c)=>$c['cols']!==[])); }
 /** Entities that can be deleted (includes review moderation). */
 public static function deletable(): array { return array_keys(self::ENT); }
 public static function stars(float $avg): string { $n=(int)round($avg); return str_repeat('★',$n).str_repeat('☆',5-$n); }
 public function rows(string $entity): array {
  return match($entity){
   'transports'=>$this->db->query('SELECT * FROM transports ORDER BY id DESC')->fetchAll(),
   'routes'=>$this->db->query('SELECT r.*,t.name AS transport_name FROM transport_routes r JOIN transports t ON t.id=r.transport_id ORDER BY r.id DESC')->fetchAll(),
   'schedules'=>$this->db->query('SELECT d.*,r.origin,r.destination,t.name AS transport_name FROM transportations d JOIN transport_routes r ON r.id=d.route_id JOIN transports t ON t.id=r.transport_id ORDER BY d.id DESC')->fetchAll(),
   'parkings'=>$this->db->query('SELECT * FROM parkings ORDER BY id DESC')->fetchAll(),
   'bookings'=>$this->db->query('SELECT b.*,u.username,d.departure_time,r.origin,r.destination FROM mobility_bookings b JOIN users u ON u.id=b.user_id JOIN transportations d ON d.id=b.transportation_id JOIN transport_routes r ON r.id=d.route_id ORDER BY b.id DESC LIMIT 200')->fetchAll(),
   'alerts'=>$this->db->query('SELECT a.*,t.name AS transport_name FROM mobility_alerts a LEFT JOIN transports t ON t.id=a.transport_id ORDER BY a.id DESC')->fetchAll(),
   'reviews'=>$this->db->query('SELECT v.*,u.username,r.origin,r.destination FROM mobility_reviews v JOIN users u ON u.id=v.user_id JOIN transport_routes r ON r.id=v.route_id ORDER BY v.id DESC LIMIT 200')->fetchAll(),
   default=>[],
  };
 }
 public function find(string $entity,int $id): ?array {
  if(!isset(self::ENT[$entity]))return null;
  $q=$this->db->prepare('SELECT * FROM '.self::ENT[$entity]['table'].' WHERE id=?');$q->execute([$id]);
  return $q->fetch()?:null;
 }
 public function exists(string $entity,int $id): bool { return $this->find($entity,$id)!==null; }
 public function save(string $entity,array $data,int $id): void {
  $cfg=self::ENT[$entity];$cols=$cfg['cols'];$vals=[];
  foreach($cols as $c)$vals[]=$data[$c];
  if($id>0){
   $q=$this->db->prepare('UPDATE '.$cfg['table'].' SET '.implode(',',array_map(fn($c)=>$c.'=?',$cols)).' WHERE id=?');
   $q->execute([...$vals,$id]);
  } else {
   $q=$this->db->prepare('INSERT INTO '.$cfg['table'].'('.implode(',',$cols).') VALUES('.implode(',',array_fill(0,count($cols),'?')).')');
   $q->execute($vals);
  }
 }
 public function delete(string $entity,int $id): void {
  $q=$this->db->prepare('DELETE FROM '.self::ENT[$entity]['table'].' WHERE id=?');$q->execute([$id]);
 }
 public function setBookingStatus(int $id,string $status): bool {
  if(!in_array($status,self::BOOKING_STATUS,true))return false;
  $q=$this->db->prepare('UPDATE mobility_bookings SET status=? WHERE id=?');$q->execute([$status,$id]);return true;
 }
 public function options(string $entity): array {
  return match($entity){
   'transports'=>$this->db->query('SELECT id,name FROM transports ORDER BY name')->fetchAll(),
   'routes'=>$this->db->query('SELECT r.id,CONCAT(r.origin," → ",r.destination," (",t.name,")") AS name FROM transport_routes r JOIN transports t ON t.id=r.transport_id ORDER BY r.origin')->fetchAll(),
   default=>[],
  };
 }
 /** Per-transport bookings / revenue / rating + totals by booking status. */
 public function analytics(): array {
  $perTransport=$this->db->query("SELECT t.id,t.name,t.type,COUNT(b.id) AS bookings,COALESCE(SUM(b.seats),0) AS seats,COALESCE(SUM(b.total_price),0) AS revenue FROM transports t LEFT JOIN transport_routes r ON r.transport_id=t.id LEFT JOIN transportations d ON d.route_id=r.id LEFT JOIN mobility_bookings b ON b.transportation_id=d.id AND b.status<>'cancelled' GROUP BY t.id,t.name,t.type ORDER BY revenue DESC,t.name")->fetchAll();
  $status=['confirmed'=>0,'completed'=>0,'cancelled'=>0];
  foreach($this->db->query('SELECT status,COUNT(*) c FROM mobility_bookings GROUP BY status')->fetchAll() as $r)$status[$r['status']]=(int)$r['c'];
  $avg=$this->db->query('SELECT COALESCE(AVG(rating),0) a,COUNT(*) n FROM mobility_reviews')->fetch();
  return ['perTransport'=>$perTransport,'status'=>$status,'avgRating'=>(float)$avg['a'],'reviewCount'=>(int)$avg['n']];
 }
 public function exportBookings(): array {
  return $this->db->query('SELECT b.id,u.username,t.name AS transport,r.origin,r.destination,b.travel_date,d.departure_time,b.seats,b.total_price,b.status,b.created_at FROM mobility_bookings b JOIN users u ON u.id=b.user_id JOIN transportations d ON d.id=b.transportation_id JOIN transport_routes r ON r.id=d.route_id JOIN transports t ON t.id=r.transport_id ORDER BY b.id')->fetchAll();
 }
 public function stats(): array {
  $c=fn(string $sql)=>(int)$this->db->query($sql)->fetchColumn();
  return [
   'lines'=>$c("SELECT COUNT(*) FROM transports WHERE status='active'"),
   'routes'=>$c('SELECT COUNT(*) FROM transport_routes'),
   'spaces'=>$c("SELECT COALESCE(SUM(available_spaces),0) FROM parkings WHERE status='open'"),
   'bookings'=>$c("SELECT COUNT(*) FROM mobility_bookings WHERE status='confirmed' AND travel_date>='".self::today()->format('Y-m-d')."'"),
  ];
 }
}
