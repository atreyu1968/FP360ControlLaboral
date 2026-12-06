'use strict';
document.querySelectorAll('form[data-geo]').forEach(form=>{
 form.addEventListener('submit',e=>{
  if(form.dataset.ready==='1')return;
  const remote=form.querySelector('input[name=remote]');
  if(remote?.checked||form.dataset.geo!=='1')return;
  e.preventDefault();
  if(form.dataset.busy==='1')return;
  form.dataset.busy='1';const button=form.querySelector('button');const message=document.getElementById('geo-message');
  if(button)button.disabled=true;if(message)message.textContent='Comprobando ubicación para este fichaje…';
  const finish=p=>{
   if(p){form.elements.latitude.value=String(p.coords.latitude);form.elements.longitude.value=String(p.coords.longitude);form.elements.accuracy.value=String(p.coords.accuracy);}
   form.dataset.ready='1';if(button)button.disabled=false;
   if(message)message.textContent=p?'Ubicación obtenida. Registrando…':'No se pudo obtener ubicación. El fichaje quedará registrado para revisión.';
   form.requestSubmit();
  };
  if(!navigator.geolocation){finish(null);return;}
  navigator.geolocation.getCurrentPosition(finish,()=>finish(null),{enableHighAccuracy:true,maximumAge:0,timeout:10000});
 });
});