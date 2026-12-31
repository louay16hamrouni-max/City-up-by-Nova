(() => {
 const form=document.getElementById('business-booking'); if(!form)return;
 const el=id=>document.getElementById('bb-'+id);
 const date=el('date'), adults=el('adults'), children=el('children'), list=el('slots'), submit=el('submit');
 let type=form.dataset.type, ap=Number(form.dataset.adultPrice), cp=Number(form.dataset.childPrice);
 let slots=[], selected=null, capacity=Number(form.dataset.capacity), discount=Number(form.dataset.discount), serial=0;
 function update(){
  const a=adults.value===''?NaN:Number(adults.value), c=children.value===''?NaN:Number(children.value), n=a+c, valid=Number.isInteger(a)&&Number.isInteger(c)&&a>=0&&c>=0&&n>=1&&n<=capacity;
  const money=v=>v.toFixed(3)+' DT';
  el('summary-adults').textContent=valid?money(a*ap):'—';el('summary-children').textContent=valid?money(c*cp):'—';el('summary-discount').textContent=discount+'%';el('summary-total').textContent=valid?type==='table'?'Free':money((a*ap+c*cp)*(100-discount)/100):a===0&&c===0?money(0):'—';
  const waiting=selected&&(selected.queued||n>selected.free);
  el('summary-date').textContent=date.value||'—';el('summary-time').textContent=selected?selected.time:'—';
  el('summary-seats').textContent=valid?String(n):'—';el('summary-free').textContent=selected?`${selected.free} / ${capacity}`:'—';
  el('slot').value=selected?selected.value:'';el('wait').value=waiting?'1':'0';
  submit.disabled=!selected||!valid||selected.mine;
  submit.textContent=waiting?'Join waiting list':type==='table'?'Reserve a table':'Confirm reservation';
  el('notice').textContent=!selected?'Select a date and time to continue.':!valid?'Choose a valid number of guests.':waiting?'Not enough immediately bookable places, or a waiting queue exists. Join the waiting list to receive an offer when possible.':'Your selected slot is currently available.';
  for(const [key,input] of [['adults',adults],['children',children]]){el(key+'-minus').disabled=Number(input.value)<=0;el(key+'-plus').disabled=n>=capacity;}
  for(const b of list.querySelectorAll('button'))b.setAttribute('aria-pressed',String(!!selected&&b.dataset.value===selected.value));
 }
 async function load(){
  const token=++serial;selected=null;slots=[];list.replaceChildren();update();
  if(!date.value||!date.checkValidity()){el('status').textContent='Choose a valid date within 90 days.';return;}
  el('status').textContent='Checking availability…';
  try{
   const params=new URLSearchParams({page:'business-availability',id:form.dataset.business,date:date.value});
   const endpoint=new URL(form.action,window.location.href);endpoint.search=params.toString();
   const response=await fetch(endpoint,{headers:{Accept:'application/json'},credentials:'same-origin',cache:'no-store'});
   if(!response.headers.get('content-type')?.includes('application/json'))throw new Error(response.redirected?'Please sign in again, then reopen this business.':`Unable to load availability (HTTP ${response.status}). Refresh the page or check the server.`);
   let data;try{data=await response.json();}catch{throw new Error('Invalid server response. Refresh the page and try again.');}if(!response.ok)throw new Error(data.error||'Availability unavailable.');
   if(token!==serial)return;
   if(!Array.isArray(data.slots)||!Number.isInteger(data.capacity)||data.capacity<1)throw new Error('Invalid availability data.');
   if(data.type!==type)throw new Error('Reservation settings changed. Reload this page.'); ap=data.adult_price/1000;cp=data.child_price/1000;capacity=data.capacity;discount=Number(data.discount)||0;adults.max=children.max=String(capacity);slots=data.slots;
   for(const slot of slots){
    const b=document.createElement('button');b.type='button';b.className='bb-slot'+(slot.queued||slot.free===0?' bb-queued':'');b.dataset.value=slot.value;b.disabled=slot.mine;
    const time=document.createElement('strong');time.textContent=slot.time;
    const detail=document.createElement('small');detail.textContent=slot.mine?'Already booked':slot.queued?'Waiting list':slot.free===0?'Full · waiting list':`${slot.free} places left`;
    b.append(time,detail);b.addEventListener('click',()=>{selected=slot;update();});list.append(b);
   }
   el('status').textContent=slots.length?'Select a slot. Full slots can be requested through the waiting list.':'No remaining slots on this date. Choose another date.';update();
  }catch(error){if(token===serial){el('status').textContent=error.message||'Unable to load availability. Try again.';}}
 }
 date.addEventListener('change',load);el('refresh').addEventListener('click',load);for(const [key,input] of [['adults',adults],['children',children]]){
  input.addEventListener('input',update);
  el(key+'-minus').addEventListener('click',()=>{input.value=String(Math.max(0,(Number(input.value)||0)-1));update();});
  el(key+'-plus').addEventListener('click',()=>{if(Number(adults.value)+Number(children.value)<capacity)input.value=String((Number(input.value)||0)+1);update();});
 }
 form.addEventListener('submit',event=>{update();if(submit.disabled){event.preventDefault();return;}submit.disabled=true;submit.textContent='Submitting…';});
 load();
})();
