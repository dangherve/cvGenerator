 'use strict';
let state=null;
let variants={};
let pendingAi=null;
const $=id=>document.getElementById(id);
const esc=value=>String(value??'').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
let toastTimer=null;
function toast(message) {
  $('toast').textContent=message;
  $('toast').classList.add('visible');
  clearTimeout(toastTimer);
  toastTimer=setTimeout(()=>$('toast').classList.remove('visible'),6000);
}
async function get(action,args={}) {
  const url=new URL(window.CV_API_URL,location.href);
  url.searchParams.set('action',action);
  Object.entries(args).forEach(([key,value])=>url.searchParams.set(key,value));
  const response=await fetch(url,{cache:'no-store',credentials:'same-origin'});
  const body=await response.text();
  let data;
  try {data=JSON.parse(body);} catch {throw Error('Réponse API invalide (HTTP '+response.status+'). Vérifie les journaux PHP.');}
  if(!response.ok) throw Error(data.error||'Erreur HTTP '+response.status);
  return data;
}
async function post(action,payload) {
  const response=await fetch(window.CV_API_URL+'?action='+encodeURIComponent(action),{
    method:'POST',credentials:'same-origin',
    headers:{'Content-Type':'application/json','X-CSRF-Token':window.CV_CSRF},
    body:JSON.stringify(payload)
  });
  if(!response.ok) {
    let message='Erreur HTTP '+response.status;
    try {message=(await response.json()).error||message;} catch {}
    throw Error(message);
  }
  return response;
}
function fillSelect(el,options,empty='') {
  el.innerHTML=(empty?'<option value="">'+esc(empty)+'</option>':'')+
    Object.entries(options).map(([key,label])=>'<option value="'+esc(key)+'">'+esc(label)+'</option>').join('');
}
function showVariants() {
  const labels={};
  for(const [id,variant] of Object.entries(variants)) labels[id]=variant.label+' ('+variant.lang+')';
  fillSelect($('variants'),labels,'— Charger une variante —');
}
function syncControls() {
  for(const key of ['profile','lang','region','template']) $(key).value=state[key];
  $('title').value=state.custom.title??'';
  $('summary').value=(state.custom.summary??[]).join('\n');
}
function prepareState() {
  return {profile:state.profile,lang:state.lang,region:state.region,template:state.template,
    custom:{...state.custom,title:state.custom.title,summary:state.custom.summary}};
}
async function reloadBase(profile,lang) {
  const data=await get('base',{profile,lang});
  state=data.state;
  clearAi();
  syncControls();
}
async function download(action,filename) {
  const btn=$(action);
  btn.disabled=true;
  try {
    const response=await post(action,{state:prepareState()});
    const url=URL.createObjectURL(await response.blob());
    const anchor=document.createElement('a');
    anchor.href=url;anchor.download=filename;
    document.body.appendChild(anchor);anchor.click();anchor.remove();
    setTimeout(()=>URL.revokeObjectURL(url),12000);
    toast('Fichier créé : '+filename);
  } catch(e) {toast(e.message);} finally {btn.disabled=false;}
}
function clearAi() {
  pendingAi=null;
  $('aiReview').hidden=true;
  $('aiChanges').textContent='';
}
async function tailor() {
  const offer=$('jobOffer').value.trim();
  if (offer.length<60) {toast('Colle une offre de 60 caractères minimum.');return;}
  const button=$('tailor');
  button.disabled=true;
  clearAi();
  try {
    const response=await post('tailor',{state:prepareState(),offer,provider:$('aiProvider').value});
    const data=await response.json();
    pendingAi=data.state;
    const sections=(pendingAi.custom.sections||[]).map(s=>s.title+': '+s.items.join(', ')).join('\n');
    const changes=Object.entries(pendingAi.custom.overrides||{}).map(([id,v])=>id+'\n'+JSON.stringify(v,null,2)).join('\n\n');
    $('aiChanges').textContent='Moteur : '+data.provider+' / '+data.model+
      '\n\nTitre : '+pendingAi.custom.title+
      '\n\nRésumé :\n'+(pendingAi.custom.summary||[]).join('\n')+
      '\n\nSections et expériences retenues :\n'+sections+
      '\n\nReformulations :\n'+changes+
      '\n\n'+data.notice;
    $('aiReview').hidden=false;
    toast('Proposition prête : vérifie-la avant de l’accepter.');
  } catch(e) {toast(e.message);} finally {button.disabled=false;}
}
function attach() {
  $('tailor').addEventListener('click',tailor);
  $('discardAi').addEventListener('click',clearAi);
  $('acceptAi').addEventListener('click',()=>{
    if (!pendingAi) return;
    state=pendingAi;
    clearAi();
    syncControls();
    toast('CV adapté appliqué. Tu peux générer le PDF ou sauvegarder une variante.');
  });
  $('title').addEventListener('input',()=>{state.custom.title=$('title').value;clearAi();});
  $('summary').addEventListener('input',()=>{state.custom.summary=$('summary').value.split('\n');clearAi();});
  for(const key of ['region','template']) $(key).addEventListener('change',()=>state[key]=$(key).value);
  for(const key of ['profile','lang']) $(key).addEventListener('change',async()=>{
    try {await reloadBase($('profile').value,$('lang').value);$('variants').value='';}
    catch(e) {toast(e.message);}
  });
  $('variants').addEventListener('change',async()=>{
    if(!$('variants').value) return;
    try {
      const data=await get('variant',{id:$('variants').value});
      state=data.state;
      clearAi();
      syncControls();
      toast('Variante chargée.');
    } catch(e) {toast(e.message);}
  });
  for(const action of ['pdf','tex','json']) $(action).addEventListener('click',()=>
    download(action,'cv_'+state.profile+'_'+state.lang+'.'+action));
  $('save').addEventListener('click',async()=>{
    const name=prompt('Nom de la variante :');
    if(name===null) return;
    try {
      const result=await (await post('save',{state:prepareState(),name})).json();
      variants=result.variants;showVariants();$('variants').value=result.id;
      toast('Variante enregistrée : '+result.id);
    } catch(e) {toast(e.message);}
  });
}
(async()=>{
  try {
    const data=await get('initial');
    state=data.state;variants=data.variants;
    const labels={};
    for(const [id,names] of Object.entries(data.profiles)) labels[id]=names.fr;
    fillSelect($('profile'),labels);showVariants();syncControls();attach();
  } catch(e) {toast('Impossible d’initialiser le générateur : '+e.message);}
})();
