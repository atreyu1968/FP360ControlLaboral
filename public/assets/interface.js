'use strict';
const shell=document.querySelector('.shell-layout'),nav=shell?.querySelector('.shell-nav'),main=shell?.querySelector('main'),toggle=document.getElementById('toggle-nav');
if(shell&&nav&&main){
 const panels=[...main.querySelectorAll(':scope > section.panel')];
 const links=[...shell.querySelectorAll('nav a[href^="#"]')];
 const more=document.getElementById('mobile-more'),backdrop=shell.querySelector('.mobile-backdrop');
 const narrow=matchMedia('(max-width:850px)');
 let opener=null;
 const groups={inicio:['inicio','presencia'],fichaje:['fichaje','movimientos-hoy'],incidencias:['incidencias','incidencias-list'],plantilla:['plantilla','alta-empleado'],empresa:['empresa','cuentas-pendientes']};
 function select(){
  let id=location.hash.slice(1);
  if(!id){try{id=sessionStorage.getItem('fp360-return-view')||'';sessionStorage.removeItem('fp360-return-view');}catch{}}
  if(!panels.some(p=>p.id===id))id=panels.some(p=>p.id==='fichaje')?'fichaje':(shell.dataset.global==='1'?'empresa':'inicio');
  if(!panels.some(p=>p.id===id))return;
  shell.dataset.view=id;
  const visible=new Set(narrow.matches&&shell.classList.contains('employee-shell')&&id==='fichaje'?['fichaje']:(groups[id]||[id]));
  panels.forEach(p=>{p.hidden=!visible.has(p.id);});
  links.forEach(a=>{const on=a.hash==='#'+id||(id==='movimientos-hoy'&&a.hash==='#fichaje'&&a.closest('.mobile-nav'));if(on){a.setAttribute('aria-current','page');const d=a.closest('details');if(d)d.open=true;}else a.removeAttribute('aria-current');});
  if(narrow.matches){collapse(true);window.scrollTo(0,0);}
  else if(location.hash)document.getElementById(id)?.scrollIntoView({block:'start'});else window.scrollTo(0,0);
 }
 function collapse(value){
  shell.classList.toggle('nav-collapsed',value);
  toggle?.setAttribute('aria-expanded',String(!value));
  more?.setAttribute('aria-expanded',String(!value&&narrow.matches));
 }
 function changeMenu(button){
  const wasClosed=shell.classList.contains('nav-collapsed');
  opener=button;collapse(!wasClosed);
  if(wasClosed&&narrow.matches)nav.querySelector('a')?.focus({preventScroll:true});
 }
 function closeMenu(){collapse(true);opener?.focus({preventScroll:true});}
 shell.classList.add('js-nav');
 if(toggle){toggle.hidden=false;collapse(narrow.matches);toggle.addEventListener('click',()=>changeMenu(toggle));}
 more?.addEventListener('click',()=>changeMenu(more));
 backdrop?.addEventListener('click',closeMenu);
 narrow.addEventListener('change',()=>{collapse(narrow.matches);select();});
 document.addEventListener('keydown',e=>{if(e.key==='Escape'&&narrow.matches&&!shell.classList.contains('nav-collapsed'))closeMenu();});
 nav.addEventListener('click',e=>{if(e.target.closest('a')&&narrow.matches)collapse(true);});
 shell.querySelector('.mobile-nav')?.addEventListener('click',e=>{const a=e.target.closest('a');if(a&&a.hash===location.hash){collapse(true);window.scrollTo(0,0);}});
 main.addEventListener('submit',e=>{const f=e.target;if(!(f instanceof HTMLFormElement)||f.method.toLowerCase()!=='post'||!['/','/worker/'].includes(new URL(f.action,location.href).pathname))return;const section=f.closest('section.panel');if(section?.id)try{sessionStorage.setItem('fp360-return-view',section.id);}catch{}});
 window.addEventListener('hashchange',select);select();
 const roster=document.querySelector('#plantilla table');
 if(roster){const rows=[...roster.tBodies[0].rows];const box=document.createElement('label');box.className='table-filter';box.textContent='Buscar en plantilla';const input=document.createElement('input');input.type='search';input.placeholder='Nombre, código, departamento…';box.append(input);const count=document.createElement('p');count.className='table-count';count.setAttribute('aria-live','polite');roster.closest('.scroll').before(box,count);const normalize=s=>s.normalize('NFD').replace(/[\u0300-\u036f]/g,'').toLowerCase();function filter(){let n=0;rows.forEach(r=>{r.hidden=!normalize(r.textContent).includes(normalize(input.value));if(!r.hidden)n++;});count.textContent=n+' de '+rows.length+' empleados';}input.addEventListener('input',filter);filter();}
}
