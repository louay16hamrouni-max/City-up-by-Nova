<?php
class ModuleController extends Controller {
 public static function modules(): array {
 return [
  'users'=>['title'=>'User & Personalization','icon'=>'fa-users','description'=>'Manage your profile, preferences and favorites.','features'=>['Register & log in','Roles: user, moderator, admin','Admin CRUD on users','Block / unblock accounts','Profile & password change','Preferences & favorites (CRUD)','Password reset by email','Activity log'],'entities'=>['User','UserPreferences','Favorite','PasswordReset','AuditLog']],
  'business'=>['title'=>'Local Businesses & Urban Services','icon'=>'fa-store','description'=>'Discover businesses, services and local offers.','features'=>['Create, update and delete businesses','Manage categories','Browse approved businesses','Register and cancel registration','Approve businesses'],'entities'=>['Business','BusinessCategory','BusinessRegistration']],
  'events'=>['title'=>'Events & Activities','icon'=>'fa-calendar-days','description'=>'Discover city events and manage reservations.','features'=>['Browse events','Make reservation','Cancel reservation','View bookings','Create event','Manage activities'],'entities'=>['Event','Activity','Reservation']],
  'finance'=>['title'=>'Premium Membership & Finance','icon'=>'fa-wallet','description'=>'Subscription plans, payments and invoices.','features'=>['Compare premium packs','Subscribe, upgrade and renew','Cancel or resume a pack','Save and manage bank cards','City Wallet top-up with cashback','Pay taxis and private cars','Pay hotels and reservations','Payment history and invoices','Admin CRUD on packs and subscriptions','Refunds'],'entities'=>['Subscription_Pack','User_Subscription','Payment','Wallet','Payment_Method','Invoice']],
  'reviews'=>['title'=>'Reviews & Ratings','icon'=>'fa-star','description'=>'Share reviews and discover community ratings.','features'=>['Add review (1-5 stars)','Edit / delete my review','One review per place','Average & weighted ranking','Moderate reviews','Manage rated destinations'],'entities'=>['Review','ReviewTarget','User']],
  'mobility'=>['title'=>'Smart Mobility & Transport','icon'=>'fa-bus','description'=>'Explore buses, taxis, louages, routes and parking.','features'=>['Find transport','Browse transport routes','Check schedules','Compare fares','Check parking','Manage mobility bookings'],'entities'=>['Transport','TransportRoute','Transportation','Parking','MobilityBooking','User']],
 ];
 }
 public function index(): void {
  $key = strtolower(trim((string)($_GET['module'] ?? '')));
  // Accept legacy aliases used by older navigation links.
  $aliases = ['event' => 'events', 'activity' => 'events', 'activities' => 'events', 'event-activities' => 'events', 'events-activities' => 'events', 'events_activities' => 'events'];
  $key = $aliases[$key] ?? $key;
  $modules = self::modules();
  if ($key !== '' && !isset($modules[$key])) {http_response_code(404);exit('Module not found');}
  $admin = ($_GET['area'] ?? '') === 'admin';
  if ($admin) AuthController::requireRole('admin','moderator');
  $this->render('modules',['title'=>'City Up | '.($key ? $modules[$key]['title'] : 'All Modules'), 'currentPage'=>'modules','modules'=>$modules,'selected'=>$key,'adminArea'=>$admin],$admin);
 }
}