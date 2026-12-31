const STORAGE_KEY='cityup_items_v1';
const TYPES=['Business','Event','Activity','Urban Service','Promotion','User'];
function allEntries(){try {const a=JSON.parse(localStorage.getItem(STORAGE_KEY)||'[]');return Array.isArray(a)?a:[]} catch{return []}}
function storeEntries(a){localStorage.setItem(STORAGE_KEY,JSON.stringify(a))}
const plural={Business:'Businesses',Event:'Events',Activity:'Activities','Urban Service':'Urban Services',Promotion:'Promotions',User:'Users'};
let activeFilter='Businesses';
const homeCards=document.getElementById('cards');
const serverBusinessCards=homeCards?Array.from(homeCards.children).filter(card=>card.classList.contains('place-card')).map(card=>card.cloneNode(true)):[];
const eventTemplate=document.getElementById('db-events-template');
const serverEventCards=()=>eventTemplate?Array.from(eventTemplate.querySelectorAll('.ev-card')).map(card=>card.cloneNode(true)):[];
function escapeHTML(s){return String(s).replace(/[&<>"']/g,ch=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[ch]))}
function businessEntries(){try{return JSON.parse(document.getElementById('db-businesses')?.dataset.items||'[]').map(b=>({id:b.id,type:'Business',name:b.name,category:b.category_name,location:b.address,status:b.status,created:b.created_at||'—',database:true}));}catch{return []}}
function databaseEventEntries(){try{return JSON.parse(document.getElementById('db-events-admin')?.dataset.items||'[]').map(e=>({id:e.id,type:'Event',name:e.title,category:'Event',location:[e.venue,e.city].filter(Boolean).join(' · '),date:e.starts_at||'—',status:e.status,database:true}));}catch{return [];}}
function combinedEntries(){return [...allEntries().filter(e=>e.type!=='Business'&&e.type!=='Event'),...businessEntries(),...databaseEventEntries()]}
const discoverPages={Businesses:'businesses',Events:'events',Activities:'activities',Reviews:'reviews',Transport:'mobility'};
const discoverViewLabels={Businesses:'View all businesses',Events:'View all events',Activities:'View all activities',Reviews:'View all reviews',Transport:'View all transport'};
let discoverRequest=0;
function renderBusinessCards(){
 const container=document.getElementById('cards');if(!container)return;
 const q=(document.getElementById('main-search')?.value||'').trim().toLowerCase();
 const cards=serverBusinessCards.filter(card=>!q||(card.dataset.search||card.textContent).toLowerCase().includes(q));
 container.className='business-cards discover-content';
 container.replaceChildren(...cards.map(card=>card.cloneNode(true)));
 const msg=document.querySelector('#discover .empty-message');
 if(msg){msg.hidden=cards.length>0;msg.textContent=q?'No matching businesses found.':'No businesses added yet.';}
}
function renderEventCards(){
 const container=document.getElementById('cards');if(!container)return;
 const q=(document.getElementById('main-search')?.value||'').trim().toLowerCase();
 const cards=serverEventCards().filter(card=>!q||(card.dataset.search||card.textContent).toLowerCase().includes(q));
 container.className='discover-content discover-module-content discover-events';
 if(cards.length){const grid=document.createElement('div');grid.className='ev-grid';cards.forEach(card=>grid.appendChild(card.cloneNode(true)));container.replaceChildren(grid);}
 else{container.innerHTML='<div class="ev-empty"><i class="fa-regular fa-calendar-xmark"></i><h3>'+ (q?'No matching events found':'No events added yet') +'</h3><p>Published upcoming events will appear here.</p></div>'; }
 const msg=document.querySelector('#discover .empty-message');if(msg)msg.hidden=true;
}
function setDiscoverActive(category){
 activeFilter=category;
 document.querySelectorAll('#discover .filter').forEach(btn=>{
  const active=btn.dataset.filter===category;
  btn.classList.toggle('active',active);btn.setAttribute('aria-selected',active?'true':'false');
 });
 const viewAll=document.getElementById('discover-view-all');
 if(viewAll){viewAll.href='index.php?page='+discoverPages[category];viewAll.innerHTML=escapeHTML(discoverViewLabels[category])+' <i class="fa-solid fa-arrow-right"></i>';}
}
function copyPageStyles(doc){
 doc.querySelectorAll('style').forEach(source=>{
  const marker=source.textContent.trim();if(!marker)return;
  const exists=Array.from(document.head.querySelectorAll('style[data-discover-style]')).some(el=>el.dataset.discoverStyle===marker.slice(0,80));
  if(!exists){const style=document.createElement('style');style.dataset.discoverStyle=marker.slice(0,80);style.textContent=source.textContent;document.head.appendChild(style);}
 });
}
function contentForCategory(doc,category){
 const selectors={
  Events:['.ev-hero','.ev-wrap'],
  Activities:['.ev-hero','.ev-wrap'],
  Reviews:['.review-hero','.review-container','.review-feed'],
  Transport:['.mob-shell']
 }[category]||[];
 const nodes=selectors.flatMap(selector=>Array.from(doc.querySelectorAll(selector)));
 return nodes;
}
async function loadDiscoverCategory(category){
 const container=document.getElementById('cards');if(!container)return;
 setDiscoverActive(category);
 if(category==='Businesses'){renderBusinessCards();return;}
 if(category==='Events'){renderEventCards();return;}
 const request=++discoverRequest;
 container.className='discover-content discover-module-content';
 container.innerHTML='<div class="discover-loading"><i class="fa-solid fa-spinner fa-spin"></i> Loading '+escapeHTML(category.toLowerCase())+'…</div>';
 const page=discoverPages[category];
 try{
  const response=await fetch('index.php?page='+encodeURIComponent(page),{credentials:'same-origin',headers:{'X-Requested-With':'XMLHttpRequest'}});
  if(!response.ok)throw new Error('HTTP '+response.status);
  const html=await response.text();
  const doc=new DOMParser().parseFromString(html,'text/html');
  if(request!==discoverRequest)return;
  copyPageStyles(doc);
  const nodes=contentForCategory(doc,category);
  if(!nodes.length)throw new Error('Could not find the '+category+' content in the response.');
  const fragment=document.createDocumentFragment();
  nodes.forEach(node=>fragment.appendChild(document.importNode(node,true)));
  container.replaceChildren(fragment);
  container.className='discover-content discover-module-content discover-'+page;
 }catch(error){
  if(request!==discoverRequest)return;
  container.innerHTML='<div class="discover-load-error"><strong>Could not load '+escapeHTML(category)+'.</strong><p>Please refresh the page and try again.</p><small>'+escapeHTML(error.message)+'</small></div>';
 }
}
document.querySelectorAll('#discover .filter[data-filter]').forEach(button=>button.addEventListener('click',()=>loadDiscoverCategory(button.dataset.filter)));
const heroSearch=document.getElementById('hero-search');
if(heroSearch)heroSearch.addEventListener('submit',event=>{
 event.preventDefault();
 if(activeFilter==='Businesses'||activeFilter==='Events'){
  if(activeFilter==='Businesses')renderBusinessCards();else renderEventCards();
  document.getElementById('discover')?.scrollIntoView({behavior:'smooth',block:'start'});
 }else{
  const page=discoverPages[activeFilter];const q=(document.getElementById('main-search')?.value||'').trim();
  loadDiscoverCategory(activeFilter).then(()=>{
   const search=document.querySelector('#cards form input[name="q"]');if(search&&q){search.value=q;search.form?.requestSubmit();}
  });
 }
});
renderBusinessCards();
function renderAdmin(){
 if(!document.querySelector('.admin-page')||!document.querySelector('.donut'))return;
 const entries=combinedEntries();
 document.querySelectorAll('.stat-card').forEach(card=>{
  if(card.dataset.live)return;
  const type=card.querySelector('span')?.textContent.trim();const count=entries.filter(e=>plural[e.type]===type).length;
  card.querySelector('strong').textContent=count.toLocaleString('en-US');
 });
 const total=entries.filter(e=>['Business','Event','Activity','Urban Service'].includes(e.type)).length;
 document.querySelector('.donut strong').textContent=total;
 const cats=['Business','Event','Activity','Urban Service'];
 const nums=cats.map(t=>entries.filter(e=>e.type===t).length);
 const colors=['#2585ef','#32b967','#ffba0a','#895ce2'];
 let sofar=0;const stops=[];
 nums.forEach((n,i)=>{if(n){const next=sofar+n/total*100;stops.push(`${colors[i]} ${sofar}% ${next}%`);sofar=next}});
 document.querySelector('.donut').style.background=stops.length?`conic-gradient(${stops.join(',')})`:'#e8edf5';
 document.querySelectorAll('.category-legend span').forEach((span,i)=>{span.textContent=`${plural[cats[i]]} (${total?Math.round(nums[i]/total*100):0}%)`});
 function table(id,type,empty){const body=document.querySelector('#'+id+' tbody');const records=entries.filter(e=>e.type===type).slice(-4).reverse();body.innerHTML=records.map(e=>type==='Business'?`<tr><td><b>${escapeHTML(e.name)}</b></td><td>${escapeHTML(e.category||'—')}</td><td><span class="status active">${escapeHTML(e.status||'Active')}</span></td><td>${escapeHTML(e.created)}</td></tr>`:`<tr><td><b>${escapeHTML(e.name)}</b></td><td>${escapeHTML(e.date||'—')}</td><td>${escapeHTML(e.location||'—')}</td></tr>`).join('')||`<tr><td class="no-records" colspan="4">${empty}</td></tr>`}
 table('recent','Business','No businesses added yet.');table('events','Event','No events added yet.');
}
let modalType='Business';
function openAddModal(type){
 if(!TYPES.includes(type))return;
 if(type==='Business'){window.location.href='index.php?page=business-admin';return;}
 modalType=type;const modal=document.getElementById('add-modal');if(!modal)return;
 modal.hidden=false;
 document.getElementById('modal-title').textContent=type==='Promotion'?'Create Promotion':'Add '+type;
 document.querySelector('.entry-category').hidden=!['Business','Activity','Urban Service'].includes(type);
 document.querySelector('.entry-location').hidden=type==='User'||type==='Promotion';
 document.querySelector('.entry-date').hidden=type!=='Event';
 document.getElementById('add-form').reset();document.getElementById('entry-name').focus();
}
function closeAddModal(){const modal=document.getElementById('add-modal');if(modal)modal.hidden=true}
const form=document.getElementById('add-form');
if(form)form.addEventListener('submit',e=>{
 e.preventDefault();const data=new FormData(form);
 const name=String(data.get('name')||'').trim();if(!name)return;
 const entry={id:Date.now(),type:modalType,name,category:String(data.get('category')||'').trim(),location:String(data.get('location')||'').trim(),date:String(data.get('date')||''),created:new Date().toLocaleDateString('en-US',{month:'short',day:'numeric',year:'numeric'})};
 const all=allEntries();all.push(entry);
 try{storeEntries(all)}catch{alert('Could not save in this browser.');return}
 closeAddModal();renderAdmin();
});
document.getElementById('add-modal')?.addEventListener('click',e=>{if(e.target.id==='add-modal')closeAddModal()});
document.addEventListener('keydown',e=>{if(e.key==='Escape')closeAddModal()});
renderAdmin();
