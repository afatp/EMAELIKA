const $=q=>document.querySelector(q), $$=q=>Array.from(document.querySelectorAll(q)),root=document.body.dataset.root;
let saved=new Set(), timer;
function readSaved(){
 try{saved=new Set(JSON.parse(localStorage.getItem("emaelika-bacaan")||"[]"))}catch{}
 update();
}
function update(){
 $$('.mark').forEach(el=>{
  let checked=saved.has(el.dataset.post);
  el.setAttribute('aria-pressed',checked);
  el.title=checked?"Hapus dari tersimpan":"Simpan tulisan";
  el.setAttribute('aria-label',el.title);
 });
 if($('#saved')){
  $$('#saved .row').forEach(el=>el.hidden=!saved.has(el.dataset.key));
  $('#empty').hidden=!!$('#saved .row:not([hidden])');
 }
}
function toast(t){let box=$('#toast');box.textContent=t;box.classList.add('on');clearTimeout(timer);timer=setTimeout(()=>box.classList.remove('on'),2100)}
$$('.mark').forEach(el=>el.onclick=()=>{
 let key=el.dataset.post;
 if(saved.has(key))saved.delete(key);else saved.add(key);
 update();
 try{localStorage.setItem("emaelika-bacaan",JSON.stringify([...saved]));toast(saved.has(key)?'Tulisan disimpan':'Dihapus dari daftar bacaan')}catch{toast('Peramban tidak mengizinkan penyimpanan')}
});
readSaved();
window.addEventListener('pageshow',readSaved);window.addEventListener('storage',readSaved);
if($('#grid')){
 const grid=$('#grid'),cards=$$('#grid article'),buttons=$$('.categories button'),sort=$('select'), more=$('.more button');
 const query=new URLSearchParams(location.search);
 let cat=query.get('kategori')||'Semua',size=+(query.get('jumlah'))||6;
 if(!buttons.some(n=>n.textContent===cat))cat='Semua';
 if(['Terlama','Judul A–Z'].includes(query.get('urut')))sort.value=query.get('urut');
 function show(change){
  buttons.forEach(el=>el.setAttribute('aria-pressed',el.textContent===cat));
  const ordered=cards.slice();
  if(sort.selectedIndex===1)ordered.reverse();
  if(sort.selectedIndex===2)ordered.sort((a,b)=>tulisan[a.dataset.id].title.localeCompare(tulisan[b.dataset.id].title,'id'));
  let count=0;
  ordered.forEach(c=>{
    c.hidden=(cat!=='Semua'&&c.dataset.category!==cat)||++count>size;
    grid.append(c);
  });
  more.hidden=count<=size;
  if(change){
   let url=new URL(location.href);
   url.search='';
   if(cat!=='Semua')url.searchParams.set('kategori',cat);
   if(sort.selectedIndex)url.searchParams.set('urut',sort.value);
   if(size!==6)url.searchParams.set('jumlah',size);
   try{history.replaceState(null,'',url)}catch{}
  }
 }
 buttons.forEach(btn=>btn.onclick=()=>{cat=btn.textContent;size=6;show(true)});
 sort.onchange=()=>{size=6;show(true)};
 more.onclick=()=>{size+=9;show(true)};
 show(false);
 const active=$('.categories [aria-pressed=true]');
 $('.categories').scrollLeft=active.offsetLeft-$('.categories').offsetLeft-6;
}
const modal=$('dialog'),field=$('dialog input'),out=$('#results');
function render(){
 const q=field.value.toLocaleLowerCase('id').trim();
 out.replaceChildren();
 const matches=tulisan.filter(p=>[p.title,p.cat,p.text].some(t=>t.toLocaleLowerCase('id').includes(q)));
 let heading=document.createElement('p');
 heading.textContent=q?(matches.length?matches.length+' hasil pencarian':'Tidak ada hasil. Coba kata lain.'):'Tulisan terbaru';
 out.append(heading);
 for(const p of matches.slice(0,q?matches.length:4)){
  let a=document.createElement('a'),meta=document.createElement('span'),title=document.createElement('strong');
  a.href=root+p.path;meta.textContent=p.cat+'  ·  '+p.date;title.textContent=p.title;
  a.append(meta,title);
  const idx=p.text.toLocaleLowerCase('id').indexOf(q);
  if(q&&idx>=0){
   const line=document.createElement('div'),mark=document.createElement('mark');
   mark.textContent=p.text.slice(idx,idx+q.length);
   line.append((idx>38?'…':'')+p.text.slice(Math.max(0,idx-38),idx),mark,p.text.slice(idx+q.length,idx+q.length+65)+(idx+q.length+65<p.text.length?'…':''));
   a.append(line);
  }
  out.append(a);
 }
 out.scrollTop=0;
}
$('.search').onclick=()=>{field.value='';render();modal.showModal();field.focus()};
field.oninput=render;
field.onkeydown=e=>{if(e.key==='Enter'&&field.value.trim())$('#results a')?.click()};
$('.dialogtop button').onclick=()=>modal.close();
modal.onclick=e=>{if(e.target===modal)modal.close()};
