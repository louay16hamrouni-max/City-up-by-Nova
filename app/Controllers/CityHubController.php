<?php
final class CityHubController extends Controller {
    public function index():void {
        $model=new CityHub();$uid=(int)($_SESSION['user_id']??0);$tab=query('tab','search');
        if(!in_array($tab,['search','plan','assistant','map','favorites','calendar','notifications','rewards','coupons'],true))$tab='search';
        if(in_array($tab,['favorites','calendar','notifications','rewards'],true))AuthController::requireAuth();
        $q=mb_substr(trim(query('q')),0,120);$budget=max(0,min(10000,(float)query('budget','20')));$items=[];$saved=[];$bookings=[];$notifications=[];$wallet=null;$level=null;$reviewPoints=0;$bookingPoints=0;
        if($uid)$saved=$model->saved($uid);
        if(in_array($tab,['search','map','favorites','plan','assistant'],true))$items=$model->catalog(in_array($tab,['search','assistant','plan'],true)?$q:'');
        if($tab==='favorites')$items=array_values(array_filter($items,fn($r)=>in_array($r['key'],$saved,true)));
        if($tab==='calendar')$bookings=$model->bookings($uid);
        if($tab==='notifications')$notifications=$model->notifications($uid);
        if($tab==='rewards'){$wallet=(new WalletService())->forUser($uid);$level=Loyalty::forPoints($wallet->getPoints());$reviewPoints=10*(int)$model->rows("SELECT COUNT(*) n FROM reviews WHERE user_id=? AND status='approved'",[$uid])[0]['n'];$bookingPoints=20*(int)$model->rows("SELECT COUNT(*) n FROM mobility_bookings WHERE user_id=? AND status='completed'",[$uid])[0]['n'];}
        $this->render('cityhub',compact('tab','q','budget','items','saved','bookings','notifications','wallet','level','reviewPoints','bookingPoints')+['title'=>'CityUp | Smart Hub','currentPage'=>'cityhub']);
    }
    public function favorite():void {verifyCsrf();$model=new CityHub();$key=post('key');if(!in_array($key,array_column($model->catalog(),'key'),true))abort(404,'Item not found');$model->toggle((int)$_SESSION['user_id'],$key);redirectTo('cityhub',['tab'=>'favorites']);}
    public function admin():void {$stats=(new CityHub())->stats();$this->render('cityhub_admin',['stats'=>$stats,'title'=>'CityUp | Global analytics','currentPage'=>'cityhub-admin'],true);}
}
