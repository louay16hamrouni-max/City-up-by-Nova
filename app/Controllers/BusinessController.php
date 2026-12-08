<?php
declare(strict_types=1);
final class BusinessController extends Controller {
 public function index(): void {
  $model=new Business();$categories=(new BusinessOwner())->publicCategories();$q=trim((string)($_GET['q']??''));$category=max(0,(int)($_GET['category']??0));
  $items=$model->all(true,$q,$category);$recommendations=AuthController::isAuthenticated()?(new BusinessAdvanced())->recommendations((int)$_SESSION['user_id']):[];
  $this->render('businesses',compact('items','categories','q','category','recommendations')+['title'=>'CityUp | Businesses','currentPage'=>'businesses']);
 }
 public function photo(): void {
  $user=AuthController::isAuthenticated()?(int)$_SESSION['user_id']:0;
  BusinessPhoto::send((int)($_GET['id']??0),$user,$user>0&&($_SESSION['role']??'')==='admin');
 }
 private function uploadedPhoto(): array|false|null {
  return BusinessPhoto::validate($_FILES['business_photo']??[],isset($_POST['remove_business_photo']));
 }
 public function detail(): void {
  $business=(new Business())->one((int)($_GET['id']??0));
  if(!$business || $business['status']!=='approved'){http_response_code(404);$business=null;}
  $settings=$business?(new BusinessAdvanced())->settings((int)$business['id']):[];$joined=false;
  if($business && AuthController::isAuthenticated()) $joined=(new BusinessRegistration())->exists((int)$_SESSION['user_id'],(int)$business['id']);
  $mallChildren=$business?(new BusinessMall())->children((int)$business['id']):[];$mallParent=$business?(new BusinessMall())->parent((int)$business['id']):null;
  $this->render('business_detail',compact('business','joined','settings','mallChildren','mallParent')+['title'=>'CityUp | Business details','currentPage'=>'businesses']);
 }
 public function join(): void {
  AuthController::requireAuth();verifyCsrf();$id=(int)($_POST['business_id']??0);
  try {(new BusinessRegistration())->join((int)$_SESSION['user_id'],$id);} catch (DomainException $e) {flash('error',$e->getMessage());}
  redirectTo('business-detail',['id'=>$id]);
 }
 public function cancel(): void {
  AuthController::requireAuth();verifyCsrf();
  (new BusinessRegistration())->cancel((int)$_SESSION['user_id'],(int)($_POST['business_id']??0));
  redirectTo('business-registrations');
 }
 public function registrations(): void {
  AuthController::requireAuth();$registrations=(new BusinessRegistration())->forUser((int)$_SESSION['user_id']);
  $this->render('business_registrations',compact('registrations')+['title'=>'CityUp | My registrations','currentPage'=>'businesses']);
 }
 public function admin(): void {
  AuthController::requireRole('admin');$model=new Business();$types=new BusinessCategory();$error='';
  if($_SERVER['REQUEST_METHOD']==='POST'){
   verifyCsrf();
   try {
    $action=(string)($_POST['action']??'');$id=(int)($_POST['id']??0);
    if($action==='mall-demo'){(new BusinessMall())->seedDemo();}
    elseif($action==='mall-assign'){(new BusinessMall())->assign($id,(int)($_POST['mall_id']??0));}
    elseif(in_array($action,['category-save','category-delete'],true)){
     if($action==='category-delete'){if(!$types->one($id))throw new DomainException('Category not found.');$types->delete($id);}
     else {$name=$this->field('name',80);$desc=$this->field('description',500,false);if($id){if(!$types->one($id))throw new DomainException('Category not found.');$types->update($id,$name,$desc);}else $types->create($name,$desc);}
    } elseif(in_array($action,['business-save','business-delete'],true)){
     if($id&&!$model->one($id))throw new DomainException('Business not found.');
     if($action==='business-delete'){if(!$id)throw new DomainException('Invalid business.');$model->delete($id);}
     else {$category=(int)($_POST['category_id']??0);$status=(string)($_POST['status']??'pending');if(!$types->one($category)||!in_array($status,['pending','approved','rejected'],true))throw new DomainException('Choose a valid category and status.');$v=[$this->field('name',100),$this->field('address',180),$this->field('description',1000),$category,$status]; $photo=$this->uploadedPhoto();if($id)$model->update($id,$v,$photo);else {$newId=$model->create($v,$photo);redirectTo('business-settings',['id'=>$newId]);}}
    } else throw new DomainException('Invalid action.');
    redirectTo('business-admin',['saved'=>1]);
   }catch(DomainException $e){$error=$e->getMessage();}catch(PDOException $e){$code=(int)($e->errorInfo[1]??0);if($code===1062)$error='This name or business/address already exists.';elseif($code===1451)$error='Cannot delete a category containing businesses.';elseif($code===1452)$error='The selected category no longer exists.';else throw $e;}
  }
  $categories=$types->all();$items=$model->all();$stats=$model->stats();$edit=$model->one((int)($_GET['edit']??0));$editCategory=$types->one((int)($_GET['edit_category']??0));$saved=isset($_GET['saved']);
  $registrations=(new BusinessRegistration())->all();$advanced=new BusinessAdvanced();$advanced->refresh();$bookings=$advanced->bookings();
  $malls=(new BusinessMall())->malls();$mallLinks=(new BusinessMall())->links();
  $this->render('business_admin',compact('malls','mallLinks','bookings','registrations','categories','items','stats','edit','editCategory','saved','error')+['title'=>'CityUp | Business management','currentPage'=>'business-admin'],true);
 }
 public function owner(): void {
  AuthController::requireAuth();
  $user=(int)$_SESSION['user_id']; $model=new BusinessOwner(); $error='';
  if(isPost()){
   verifyCsrf();
   try {
    $action=post('action'); $id=filter_var($_POST['id']??0,FILTER_VALIDATE_INT,['options'=>['min_range'=>0]]);
    if($id===false)throw new DomainException('Invalid record.');
    switch($action){
     case 'category-save': $model->saveCategory($user,$id,$this->field('name',80),$this->field('description',500,false)); break;
     case 'category-delete': $model->deleteCategory($user,$id); break;
     case 'business-save':
      $category=filter_var($_POST['category_id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
      if($category===false)throw new DomainException('Choose a valid category.');
      $model->saveBusiness($user,$id,[$this->field('name',100),$this->field('address',180),$this->field('description',1000),$category],$this->uploadedPhoto()); break;
     case 'business-delete': $model->deleteBusiness($user,$id); break;
     default: throw new DomainException('Invalid action.');
    }
    flash('success','Changes saved. New or edited businesses require admin approval.');redirectTo('business-owner');
   }catch(DomainException $e){$error=$e->getMessage();}catch(PDOException $e){$code=(int)($e->errorInfo[1]??0);if($code===1062)$error='This category name or business/address already exists.';elseif($code===1451||$code===1452)$error='The record is linked to another record. Refresh and try again.';elseif(in_array($code,[1205,1213],true))$error='Another update is in progress. Please retry.';else throw $e;}
  }
  $items=$model->businesses($user);$categories=$model->categories($user);$choices=$model->choices($user);
  $edit=$model->findOwned($items,(int)($_GET['edit']??0));$editCategory=$model->findOwned($categories,(int)($_GET['edit_category']??0));
  $this->render('business_owner',compact('items','categories','choices','edit','editCategory','error')+['title'=>'CityUp | My businesses','currentPage'=>'businesses']);
 }
 private function field(string $key,int $max,bool $required=true): string {$raw=$_POST[$key]??'';if(!is_string($raw))throw new DomainException('Invalid '.$key.'.');$v=trim($raw);if(($required&&$v==='')||(function_exists('mb_strlen') ? mb_strlen($v, 'UTF-8') : strlen($v))>$max)throw new DomainException('Invalid '.$key.' (maximum '.$max.' characters).');return $v;}
}
