<?php
declare(strict_types=1);
class MobilityController extends Controller {
 private Mobility $m;
 private const ERRORS=[
  'invalid'=>'Invalid booking request.',
  'date'=>'Choose a travel date between today and the next 90 days.',
  'days'=>'This departure does not run on the selected day.',
  'full'=>'Not enough seats left for this departure and date.',
 ];
 private const NOTICES=[
  'booked'=>'Booking confirmed!','cancelled'=>'Booking cancelled.','nocancel'=>'This booking can no longer be cancelled.',
  'updated'=>'Booking updated.','noedit'=>'This booking can no longer be edited.',
  'reviewed'=>'Thanks! Your review has been saved.','reviewdeleted'=>'Your review was deleted.',
  'noreview'=>'You can review a route only after travelling on it.','badreview'=>'Please give a rating (1–5) and a comment of 5 to 500 characters.',
 ];
 public function __construct(){ $this->m=new Mobility(); }
 private function front(string $view,array $data=[]): void {
  $this->render($view,$data+['title'=>'City Up | Smart Mobility & Transport','currentPage'=>'mobility']);
 }
 private function uid(): int { return (int)($_SESSION['user_id']??0); }
 private function dates(): array {
  $t=Mobility::today();return ['minDate'=>$t->format('Y-m-d'),'maxDate'=>$t->modify('+90 days')->format('Y-m-d')];
 }
 /** Alerts split into general ones and ones grouped by transport id. */
 private function alerts(): array {
  $all=$this->m->activeAlerts();$general=[];$byTransport=[];
  foreach($all as $a){ if($a['transport_id']===null)$general[]=$a; else $byTransport[(int)$a['transport_id']][]=$a; }
  return [$general,$byTransport];
 }

 // ---------- Front office ----------
 public function index(): void {
  $from=mb_substr(trim((string)($_GET['from']??'')),0,80);
  $to=mb_substr(trim((string)($_GET['to']??'')),0,80);
  $type=(string)($_GET['type']??'');if(!isset(Mobility::TYPES[$type]))$type='';
  $sort=(string)($_GET['sort']??'fare');if(!in_array($sort,['fare','duration','distance','rating'],true))$sort='fare';
  $routes=$this->m->searchRoutes($from,$to,$type,$sort);
  $cheapest=$fastest=null;
  if(count($routes)>1){$cheapest=(float)min(array_column($routes,'fare'));$fastest=(int)min(array_column($routes,'duration_min'));}
  $error=self::ERRORS[(string)($_GET['error']??'')]??null;
  [$generalAlerts,$alertsByTransport]=$this->alerts();
  $favIds=$this->uid()?$this->m->favoriteIds($this->uid()):[];
  $this->front('mobility',compact('routes','from','to','type','sort','cheapest','fastest','error','generalAlerts','alertsByTransport','favIds')+$this->dates()+['logged'=>$this->uid()>0,'favBack'=>'index']);
 }
 public function route(): void {
  $route=$this->m->route((int)($_GET['id']??0));
  if(!$route){http_response_code(404);exit('Route not found');}
  $uid=$this->uid();
  [$generalAlerts,$alertsByTransport]=$this->alerts();
  $this->front('mobility_route',[
   'r'=>$route,'reviews'=>$this->m->reviews((int)$route['id']),'logged'=>$uid>0,'uid'=>$uid,
   'canReview'=>$uid>0&&$this->m->canReview($uid,(int)$route['id']),'myReview'=>$uid>0?$this->m->myReview($uid,(int)$route['id']):null,
   'favIds'=>$uid?$this->m->favoriteIds($uid):[],'generalAlerts'=>$generalAlerts,'alertsByTransport'=>$alertsByTransport,
   'cheapest'=>null,'fastest'=>null,'favBack'=>'route','notice'=>self::NOTICES[(string)($_GET['notice']??'')]??null,
   'error'=>self::ERRORS[(string)($_GET['error']??'')]??null,
  ]+$this->dates());
 }
 public function parking(): void {
  $search=mb_substr(trim((string)($_GET['q']??'')),0,80);
  $onlyAvailable=!empty($_GET['available']);
  $this->front('mobility_parking',['parkings'=>$this->m->parkings($search,$onlyAvailable),'search'=>$search,'onlyAvailable'=>$onlyAvailable]);
 }
 public function favorites(): void {
  [$generalAlerts,$alertsByTransport]=$this->alerts();
  $routes=$this->m->favoriteRoutes($this->uid());
  $this->front('mobility_favorites',['routes'=>$routes,'favIds'=>array_map(fn($r)=>(int)$r['id'],$routes),'generalAlerts'=>$generalAlerts,'alertsByTransport'=>$alertsByTransport,
   'cheapest'=>null,'fastest'=>null,'logged'=>true,'favBack'=>'favorites']+$this->dates());
 }
 public function favoriteToggle(): void {
  verifyCsrf();
  $routeId=(int)($_POST['route_id']??0);$this->m->toggleFavorite($this->uid(),$routeId);
  match((string)($_POST['back']??'')){
   'favorites'=>redirectTo('mobility-favorites'),
   'route'=>redirectTo('mobility-route',['id'=>$routeId]),
   default=>redirectTo('mobility'),
  };
 }
 public function bookings(): void {
  $this->front('mobility_bookings',['bookings'=>$this->m->userBookings($this->uid()),'notice'=>self::NOTICES[(string)($_GET['notice']??'')]??null,'today'=>Mobility::today()->format('Y-m-d')]);
 }
 public function book(): void {
  verifyCsrf();
  $result=$this->m->book($this->uid(),(int)($_POST['departure_id']??0),(string)($_POST['travel_date']??''),(int)($_POST['seats']??0));
  if($result==='ok')redirectTo('mobility-bookings',['notice'=>'booked']);
  redirectTo('mobility',['error'=>$result]);
 }
 public function cancel(): void {
  verifyCsrf();
  $ok=$this->m->cancelBooking((int)($_POST['id']??0),$this->uid());
  redirectTo('mobility-bookings',['notice'=>$ok?'cancelled':'nocancel']);
 }
 public function bookingEdit(): void {
  $id=(int)($_GET['id']??($_POST['id']??0));
  $b=$this->m->booking($id,$this->uid());
  $today=Mobility::today()->format('Y-m-d');
  if(!$b||$b['status']!=='confirmed'||$b['travel_date']<$today)redirectTo('mobility-bookings',['notice'=>'noedit']);
  $error=null;
  if($_SERVER['REQUEST_METHOD']==='POST'){
   verifyCsrf();
   $date=(string)($_POST['travel_date']??'');$seats=(int)($_POST['seats']??0);
   $res=$this->m->updateBooking($id,$this->uid(),$date,$seats);
   if($res==='ok')redirectTo('mobility-bookings',['notice'=>'updated']);
   $error=self::ERRORS[$res]??self::ERRORS['invalid'];http_response_code(422);
  }
  $this->front('mobility_booking_edit',['b'=>$b,'error'=>$error]+$this->dates());
 }
 public function ticket(): void {
  $b=$this->m->booking((int)($_GET['id']??0),$this->uid());
  if(!$b||$b['status']==='cancelled')redirectTo('mobility-bookings',['notice'=>'noedit']);
  $this->front('mobility_ticket',['b'=>$b,'ref'=>'CU-'.str_pad((string)$b['id'],6,'0',STR_PAD_LEFT)]);
 }
 public function reviewSave(): void {
  verifyCsrf();
  $routeId=(int)($_POST['route_id']??0);$rating=(int)($_POST['rating']??0);$comment=trim((string)($_POST['comment']??''));
  if(!$this->m->exists('routes',$routeId)){http_response_code(404);exit('Route not found');}
  if(!$this->m->canReview($this->uid(),$routeId))redirectTo('mobility-route',['id'=>$routeId,'notice'=>'noreview']);
  $len=mb_strlen($comment);
  if($rating<1||$rating>5||$len<5||$len>500)redirectTo('mobility-route',['id'=>$routeId,'notice'=>'badreview']);
  $this->m->saveReview($this->uid(),$routeId,$rating,$comment);
  redirectTo('mobility-route',['id'=>$routeId,'notice'=>'reviewed']);
 }
 public function reviewDelete(): void {
  verifyCsrf();
  $this->m->deleteReview((int)($_POST['id']??0),$this->uid());
  redirectTo('mobility-route',['id'=>(int)($_POST['route_id']??0),'notice'=>'reviewdeleted']);
 }

 // ---------- Back office ----------
 public function admin(): void { AuthController::requireRole('admin'); $this->adminPage(); }
 private function adminPage(string $tab='',array $errors=[],array $old=[]): void {
  if($tab==='')$tab=(string)($_GET['tab']??'transports');
  if(!in_array($tab,[...Mobility::entities(),'bookings','reviews','analytics'],true))$tab='transports';
  $edit=null;$editId=(int)($_GET['edit']??($_POST['id']??0));
  if(in_array($tab,Mobility::entities(),true)&&$editId>0)$edit=$this->m->find($tab,$editId);
  $notice=['saved'=>'Saved.','deleted'=>'Deleted.','status'=>'Booking updated.'][(string)($_GET['notice']??'')]??null;
  $this->render('mobility_admin',[
   'title'=>'CityUp | Mobility Management','currentPage'=>'mobility-admin','tab'=>$tab,'rows'=>$this->m->rows($tab),
   'stats'=>$this->m->stats(),'edit'=>$edit,'old'=>$old,'errors'=>$errors,'notice'=>$notice,
   'analytics'=>$tab==='analytics'?$this->m->analytics():null,
   'transportOptions'=>$this->m->options('transports'),'routeOptions'=>$this->m->options('routes'),
  ],true);
 }
 /** @return array{0:array,1:array} [clean data, errors] */
 private function clean(string $entity): array {
  $in=fn(string $k)=>trim((string)($_POST[$k]??''));
  $e=[];$d=[];
  $text=function(string $k,string $label,int $min=2,int $max=80) use($in,&$e,&$d){
   $v=$in($k);$l=mb_strlen($v);
   if($l<$min||$l>$max)$e[]="{$label}: {$min}–{$max} characters.";$d[$k]=$v;
  };
  $num=function(string $k,string $label,float $min,float $max,int $dec) use($in,&$e,&$d){
   $v=str_replace(',','.',$in($k));
   if(!is_numeric($v)||(float)$v<$min||(float)$v>$max){$e[]="{$label}: number between {$min} and {$max}.";$d[$k]=0;}
   else $d[$k]=$dec===0?(int)round((float)$v):number_format((float)$v,$dec,'.','');
  };
  switch($entity){
   case 'transports':
    $text('name','Name');$text('operator','Operator');
    $d['type']=$in('type');if(!isset(Mobility::TYPES[$d['type']]))$e[]='Choose a valid type.';
    $d['status']=$in('status');if(!in_array($d['status'],['active','inactive'],true))$e[]='Choose a valid status.';
    break;
   case 'routes':
    $d['transport_id']=(int)$in('transport_id');if(!$this->m->exists('transports',$d['transport_id']))$e[]='Choose an existing transport.';
    $text('origin','Origin');$text('destination','Destination');
    if(mb_strtolower($d['origin'])===mb_strtolower($d['destination']))$e[]='Origin and destination must differ.';
    $num('distance_km','Distance (km)',0.1,2000,1);$num('duration_min','Duration (min)',1,1440,0);$num('fare','Fare (TND)',0,500,3);
    break;
   case 'schedules':
    $d['route_id']=(int)$in('route_id');if(!$this->m->exists('routes',$d['route_id']))$e[]='Choose an existing route.';
    $d['departure_time']=$in('departure_time');
    if(!preg_match('/^([01]\d|2[0-3]):[0-5]\d$/D',$d['departure_time']))$e[]='Departure time must be HH:MM.';else $d['departure_time'].=':00';
    $d['days']=$in('days');if(!isset(Mobility::DAYS[$d['days']]))$e[]='Choose valid days.';
    $num('capacity','Capacity',1,1000,0);
    break;
   case 'parkings':
    $text('name','Name');$text('address','Address',2,150);
    $num('total_spaces','Total spaces',1,100000,0);$num('available_spaces','Available spaces',0,100000,0);
    if(is_int($d['total_spaces']??null)&&is_int($d['available_spaces']??null)&&$d['available_spaces']>$d['total_spaces'])$e[]='Available spaces cannot exceed total spaces.';
    $num('hourly_rate','Hourly rate (TND)',0,100,3);
    $d['status']=$in('status');if(!in_array($d['status'],['open','closed'],true))$e[]='Choose a valid status.';
    break;
   case 'alerts':
    $tid=$in('transport_id');
    if($tid===''){$d['transport_id']=null;}
    else{$d['transport_id']=(int)$tid;if(!$this->m->exists('transports',$d['transport_id']))$e[]='Choose an existing transport (or leave empty for a general alert).';}
    $text('title','Title',3,100);$text('message','Message',3,300);
    $d['severity']=$in('severity');if(!isset(Mobility::SEVERITY[$d['severity']]))$e[]='Choose a valid severity.';
    $d['status']=$in('status');if(!in_array($d['status'],['active','resolved'],true))$e[]='Choose a valid status.';
    break;
  }
  return [$d,$e];
 }
 public function save(): void {
  AuthController::requireRole('admin');verifyCsrf();
  $tab=(string)($_POST['entity']??'');
  if(!in_array($tab,Mobility::entities(),true)){http_response_code(422);exit('Invalid entity');}
  $id=(int)($_POST['id']??0);
  if($id>0&&!$this->m->exists($tab,$id)){http_response_code(404);exit('Not found');}
  [$data,$errors]=$this->clean($tab);
  if($errors){http_response_code(422);$this->adminPage($tab,$errors,$data);return;}
  $this->m->save($tab,$data,$id);
  redirectTo('mobility-admin',['tab'=>$tab,'notice'=>'saved']);
 }
 public function delete(): void {
  AuthController::requireRole('admin');verifyCsrf();
  $tab=(string)($_POST['entity']??'');
  if(!in_array($tab,Mobility::deletable(),true)){http_response_code(422);exit('Invalid entity');}
  $this->m->delete($tab,(int)($_POST['id']??0));
  redirectTo('mobility-admin',['tab'=>$tab,'notice'=>'deleted']);
 }
 public function bookingStatus(): void {
  AuthController::requireRole('admin');verifyCsrf();
  if(!$this->m->setBookingStatus((int)($_POST['id']??0),(string)($_POST['status']??''))){http_response_code(422);exit('Invalid status');}
  redirectTo('mobility-admin',['tab'=>'bookings','notice'=>'status']);
 }
 /** CSV export of all bookings (admin). Cells are neutralised against spreadsheet formula injection. */
 public function exportCsv(): void {
  AuthController::requireRole('admin');
  header('Content-Type: text/csv; charset=utf-8');
  header('Content-Disposition: attachment; filename="mobility_bookings_'.date('Ymd').'.csv"');
  $out=fopen('php://output','w');fwrite($out,"\xEF\xBB\xBF");
  $safe=fn($v)=>is_string($v)&&$v!==''&&strpos("=+-@\t\r",$v[0])!==false?"'".$v:$v;
  $rows=$this->m->exportBookings();
  fputcsv($out,['id','user','transport','origin','destination','travel_date','departure','seats','total_tnd','status','created_at'],';','"','');
  foreach($rows as $r)fputcsv($out,array_map($safe,array_values($r)),';','"','');
  fclose($out);exit;
 }
}
