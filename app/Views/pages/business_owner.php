<link rel="stylesheet" href="public/business-photo.css?v=1">
<section class="cu-user-shell">
  <div class="cu-user-head"><span>BUSINESS OWNER</span><h1>My businesses &amp; categories</h1><p>Manage your own listings. New or edited businesses are submitted for admin approval.</p><a class="btn btn-outline" href="index.php?page=businesses">Back to businesses</a></div>
  <?php if($error):?><p class="auth-error" role="alert"><?=h($error)?></p><?php endif;?>
  <div class="cu-user-card">
    <h2><?=$editCategory?'Edit category':'Create a category'?></h2>
    <form method="post" class="cu-user-form" data-validate novalidate>
      <?=csrfField()?><input type="hidden" name="id" value="<?=(int)($editCategory['id']??0)?>">
      <label>Category name<input name="name" required maxlength="80" data-label="Category name" value="<?=h($editCategory['name']??'')?>"></label>
      <label>Description<textarea name="description" maxlength="500" data-label="Description"><?=h($editCategory['description']??'')?></textarea></label>
      <button class="btn btn-primary" name="action" value="category-save">Save category</button><a href="index.php?page=business-owner">Cancel</a>
    </form>
    <h3>My categories</h3>
    <?php if(!$categories):?><p>No categories created yet.</p><?php endif;?>
    <?php foreach($categories as $c):?><article><h3><?=h($c['name'])?></h3><p><?=h($c['description'])?> · <?=(int)$c['total']?> linked businesses</p>
      <form method="post" data-confirm="Delete this category?"><?=csrfField()?><input type="hidden" name="id" value="<?=(int)$c['id']?>"><a class="btn btn-outline" href="index.php?page=business-owner&amp;edit_category=<?=(int)$c['id']?>">Edit</a> <button class="btn btn-outline" name="action" value="category-delete" <?=$c['total']?'disabled':''?>>Delete</button></form></article><hr><?php endforeach;?>
  </div>
  <div class="cu-user-card">
    <h2><?=$edit?'Edit business':'Add business'?></h2>
    <?php if(!$choices):?><p>Create a category first.</p><?php else:?>
    <form method="post" enctype="multipart/form-data" class="cu-user-form" data-validate novalidate>
      <?=csrfField()?><input type="hidden" name="id" value="<?=(int)($edit['id']??0)?>">
      <label>Business name<input name="name" required maxlength="100" data-label="Business name" value="<?=h($edit['name']??'')?>"></label>
      <label>Address<input name="address" required maxlength="180" data-label="Address" value="<?=h($edit['address']??'')?>"></label>
      <label>Description<textarea name="description" required maxlength="1000" data-label="Description"><?=h($edit['description']??'')?></textarea></label>
      <label>Category<select name="category_id" required data-label="Category"><option value="">Choose a category</option><?php foreach($choices as $c):?><option value="<?=(int)$c['id']?>" <?=(int)($edit['category_id']??0)===(int)$c['id']?'selected':''?>><?=h($c['name'])?></option><?php endforeach;?></select></label>
      <?php require __DIR__.'/../partials/business_photo_field.php';?><button class="btn btn-primary" name="action" value="business-save">Submit for approval</button><a href="index.php?page=business-owner">Cancel</a>
    </form><?php endif;?>
  </div>
  <div class="cu-user-card"><h2>My listings (<?=count($items)?>)</h2>
    <?php if(!$items):?><p>No listings yet.</p><?php endif;?>
    <?php foreach($items as $b):?><article><?=BusinessPhoto::markup($b)?><h3><?=h($b['name'])?></h3><p><?=h($b['category_name'])?> · <strong><?=h(ucfirst($b['status']))?></strong> · <?=h($b['address'])?></p><p><?=nl2br(h($b['description']))?></p>
      <form method="post" data-confirm="Delete this business? Existing reservation history prevents deletion."><?=csrfField()?><input type="hidden" name="id" value="<?=(int)$b['id']?>"><a class="btn btn-outline" href="index.php?page=business-owner&amp;edit=<?=(int)$b['id']?>">Edit</a> <button class="btn btn-outline" name="action" value="business-delete">Delete</button> <?php if($b['status']==='approved'):?><a class="btn btn-outline" href="index.php?page=business-detail&amp;id=<?=(int)$b['id']?>">View public listing</a><?php endif;?></form></article><hr><?php endforeach;?>
  </div>
</section>

<script src="public/js/business-photo.js?v=1" defer></script>
