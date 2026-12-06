'use strict';
const shell=document.querySelector('.shell-layout'),nav=shell?.querySelector('.shell-nav'),main=shell?.querySelector('main'),toggle=document.getElementById('toggle-nav');
if(shell&&nav&&main){
 const panels=[...main.querySelectorAll(':scope > section.panel')];
 const links=[...nav.querySelectorAll('a[href^="#"]')];
 const groups={inicio:['inicio','presencia'],fichaje:['fichaje','movimientos-hoy'],incidencias:['incidencias','incidencias-list'],plantilla:['plantilla','alta-empleado'],empresa:['empresa','nueva-empresa','centros']};
 function select(){
  let id=location.hash.slice(1);
  if(!id){try{id=sessionStorage.getItem('fp360-return-view')||'';sessionStorage.removeItem('fp360-return-view');}catch{}}
  if(!panels.some(p=>p.id===id))id=panels.some(p=>p.id==='fichaje')?'fichaje':'inicio';
  if(!panels.some(p=>p.id===id))return;
  const visible=new Set(groups[id]||[id]);
  panels.forEach(p=>{p.hidden=!visible.has(p.id);});
  links.forEach(a=>{const on=a.hash==='#'+id;if(on){a.setAttribute('aria-current','page');const d=a.closest('details');if(d)d.open=true;}else a.removeAttribute('aria-current');});
  if(location.hash)document.getElementById(id)?.scrollIntoView({block:'start'});else window.scrollTo(0,0);
 }
 const narrow=matchMedia('(max-width:850px)');
 function collapse(value){shell.classList.toggle('nav-collapsed',value);toggle?.setAttribute('aria-expanded',String(!value));}
 if(toggle){toggle.hidden=false;collapse(narrow.matches);toggle.addEventListener('click',()=>collapse(!shell.classList.contains('nav-collapsed')));}
 nav.addEventListener('click',e=>{if(e.target.closest('a')&&narrow.matches)collapse(true);});
 main.addEventListener('submit',e=>{const f=e.target;if(!(f instanceof HTMLFormElement)||f.method.toLowerCase()!=='post'||new URL(f.action,location.href).pathname!=='/')return;const section=f.closest('section.panel');if(section?.id)try{sessionStorage.setItem('fp360-return-view',section.id);}catch{}});
 window.addEventListener('hashchange',select);select();
 const roster=document.querySelector('#plantilla table');
 if(roster){const rows=[...roster.tBodies[0].rows];const box=document.createElement('label');box.className='table-filter';box.textContent='Buscar en plantilla';const input=document.createElement('input');input.type='search';input.placeholder='Nombre, código, departamento…';box.append(input);const count=document.createElement('p');count.className='table-count';count.setAttribute('aria-live','polite');roster.closest('.scroll').before(box,count);const normalize=s=>s.normalize('NFD').replace(/[\u0300-\u036f]/g,'').toLowerCase();function filter(){let n=0;rows.forEach(r=>{r.hidden=!normalize(r.textContent).includes(normalize(input.value));if(!r.hidden)n++;});count.textContent=n+' de '+rows.length+' empleados';}input.addEventListener('input',filter);filter();}
}
