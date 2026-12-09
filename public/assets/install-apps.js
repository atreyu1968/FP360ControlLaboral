'use strict';
document.querySelectorAll('.install-copy').forEach(button=>{
 button.addEventListener('click',async()=>{
  const card=button.closest('.install-app-card'),status=card.querySelector('.install-copy-status'),input=card.querySelector('input[readonly]');
  try{await navigator.clipboard.writeText(button.dataset.url);status.textContent='Enlace copiado.';}
  catch{input.focus();input.select();status.textContent='Enlace seleccionado. Cópialo desde el menú del dispositivo.';}
 });
});
