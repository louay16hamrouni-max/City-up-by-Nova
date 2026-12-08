<div class="cu-business-photo-field">
 <?php if($edit):?><?=BusinessPhoto::markup($edit)?><?php endif;?>
 <label>Business photo<input type="file" name="business_photo" accept="image/jpeg,image/png,image/webp" data-business-photo></label>
 <small>JPG, PNG or WebP · max 2 MB · up to 4000 × 4000 px</small>
 <img class="cu-business-photo" data-photo-preview hidden alt="New photo preview">
 <p data-photo-error role="alert" style="color:#c24141"></p>
 <?php if($edit && BusinessPhoto::exists((int)$edit['id'])):?><label><input type="checkbox" name="remove_business_photo" value="1"> Remove current photo</label><?php endif;?>
</div>
