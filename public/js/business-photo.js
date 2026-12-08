'use strict';
document.querySelectorAll('[data-business-photo]').forEach(input=>{
 const field=input.closest('.cu-business-photo-field'),preview=field.querySelector('[data-photo-preview]'),error=field.querySelector('[data-photo-error]'),remove=field.querySelector('[name=remove_business_photo]');
 let version=0;
 function check(){const f=input.files[0];return f&&remove?.checked?'Choose a new photo or remove the current photo, not both.':f&&(!['image/jpeg','image/png','image/webp'].includes(f.type)||f.size>2097152)?'Choose a JPG, PNG or WebP image up to 2 MB.':'';}
 function update(){error.textContent=check();const current=++version;preview.hidden=true;preview.removeAttribute('src');if(input.files[0]&&!error.textContent){const reader=new FileReader();reader.onload=()=>{if(current===version){preview.src=reader.result;preview.hidden=false;}};reader.readAsDataURL(input.files[0]);}}
 input.addEventListener('change',update);remove?.addEventListener('change',update);input.form.addEventListener('submit',e=>{const message=check();if(message){e.preventDefault();error.textContent=message;input.focus();}});
});
