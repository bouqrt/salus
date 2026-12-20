import React, {useEffect, useState} from 'react'
import {createRoot} from 'react-dom/client'

const root=document.querySelector('#root')
const demo=root.dataset.demo==='1'
const auth=root.dataset.session==='1'
const csrf=document.querySelector('meta[name="csrf-token"]').content
const labels=['Accueil','Praticiens','Rendez-vous','Journal','Profil']
const severity={mild:'Légère',moderate:'Modérée',severe:'Forte'}
const date=value=>new Date(value.replace(' ','T')+'Z').toLocaleString('fr-FR',{dateStyle:'long',timeStyle:'short',timeZone:'UTC'})
const fields=e=>Object.fromEntries(new FormData(e.currentTarget))

async function api(path,method='GET',body){
 const result=await fetch(path,{method,headers:{'X-CSRF-TOKEN':csrf,Accept:'application/json','Content-Type':'application/json'},body:JSON.stringify(body)})
 const json=await result.json().catch(()=>({}))
 if(!result.ok)throw Error(result.status===419?'Session expirée, rechargez la page.':json.message||'Échec de la demande. Réessayez.')
 return json.data??json
}

function Guest(){
 const [register,toggle]=useState(false)
 const [error,setError]=useState('')
 async function submit(e){
  e.preventDefault()
  const data=fields(e)
  try{
   if(register)await api('/api/register','POST',data)
   await api('/session','POST',data)
   location.reload()
  }catch(err){setError(err.message)}
 }
 return <main className="landing"><div><small>Votre espace patient</small><h1>Vos consultations, <em>à votre rythme.</em></h1>
 <p>Retrouvez vos rendez-vous, choisissez un praticien et gardez une trace de vos observations.</p>
 {demo&&<form method="post" action="/demo"><input type="hidden" name="_token" value={csrf}/><button>Découvrir la démo</button><p>Sans inscription · Données fictives</p></form>}</div>
 {demo?<svg viewBox="0 0 440 390" role="img" aria-label="Calendrier de consultation">
 <circle cx="211" cy="191" r="181" fill="#cdeae9"/><rect x="67" y="77" width="300" height="245" fill="#fff" rx="22"/>
 <path d="M67 145V99q0-22 22-22h256q22 0 22 22v46Z" fill="#086869"/>
 {[129,304].map(x=><path key={x} d={'M'+x+' 55v45'} stroke="#194052" strokeWidth="17" strokeLinecap="round"/>)}
 {Array.from({length:12},(_,i)=><rect key={i} x={95+i%4*66} y={167+Math.floor(i/4)*45} rx="9" width="43" height="30" fill={i===6?'#107f81':'#dfedf6'}/>)}
 <circle cx="338" cy="292" r="65" fill="#f6cc84"/><path d="m306 291 22 22 43-46" stroke="#173b4a" fill="none" strokeWidth="12" strokeLinecap="round"/>
 </svg>:<section><h2>{register?'Créer mon compte':'Connexion'}</h2>
 <form onSubmit={submit} className="stack">
 {register&&<label>Nom complet<input name="name" required/></label>}
 <label>Adresse e-mail<input name="email" type="email" required/></label>
 <label>Mot de passe<input name="password" type="password" minLength="8" required/></label>
 {register&&<label>Confirmation<input type="password" name="password_confirmation" required/></label>}
 {error&&<p role="alert">{error}</p>}
 <button>{register?'Créer le compte':'Se connecter'}</button></form>
 <button className="link" onClick={()=>{toggle(!register);setError('')}}>{register?'Déjà inscrit ?':'Créer mon compte'}</button></section>}
 </main>
}

function Directory({doctors,run}){
 const [query,search]=useState({name:'',city:'',specialty:''})
 const [selected,choose]=useState(null)
 const [slots,show]=useState(null)
 const [page,paginate]=useState(0)
 useEffect(()=>{
  let active=true
  if(selected)api('/api/doctors/'+selected.id+'/slots').then(data=>{if(active)show(data)}).catch(()=>{if(active)show(false)})
  return ()=>{active=false}
 },[selected])
 const results=doctors.filter(doc=>Object.entries(query).every(([k,v])=>doc[k].toLowerCase().includes(v.toLowerCase())))
 const update=e=>{search({...query,[e.target.name]:e.target.value});paginate(0)}
 if(selected)return <section><button className="link" onClick={()=>choose(null)}>Retour à l’annuaire</button>
 <h2>Dr {selected.name}</h2><p>{selected.specialty} · {selected.city} · {selected.years_of_experience} ans d’expérience</p>
 <p>Consultation à {selected.consultation_price} DH · Horaires en UTC</p>
 {slots===null?<p>Chargement…</p>:slots===false?<p role="alert">Impossible de charger les horaires.</p>:!slots.length?<p>Aucune disponibilité dans les 21 prochains jours.</p>:
 <form className="stack" onSubmit={e=>{e.preventDefault();run('/api/appointments','POST',{doctor_id:selected.id,...fields(e)},2)}}>
 <label>Prochains créneaux<select name="appointment_date">{slots.map(t=><option value={t} key={t}>{date(t)}</option>)}</select></label>
 {demo?<p>Les réservations sont désactivées en démo.</p>:<button>Confirmer le rendez-vous</button>}
 </form>}</section>
 return <><section className="filters"><label>Nom<input name="name" type="search" value={query.name} onChange={update}/></label>
 {['city','specialty'].map(key=><label key={key}>{key==='city'?'Ville':'Spécialité'}<select name={key} value={query[key]} onChange={update}><option value="">Toutes</option>
 {[...new Set(doctors.map(d=>d[key]))].map(v=><option key={v}>{v}</option>)}</select></label>)}</section>
 <div className="tiles">{results.slice(page*6,page*6+6).map(doc=><section key={doc.id}><div className="avatar">{doc.name.split(' ').map(s=>s[0]).join('')}</div>
 <h2>Dr {doc.name}</h2><p>{doc.specialty} · {doc.city}</p><p>{doc.consultation_price} DH</p>
 <button onClick={()=>{choose(doc);show(null)}}>Voir les créneaux</button></section>)}</div>
 {!results.length&&<p>Aucun praticien pour ces critères.</p>}
 <div className="row">{page>0&&<button onClick={()=>paginate(page-1)}>Précédente</button>}{(page+1)*6<results.length&&<button onClick={()=>paginate(page+1)}>Suivante</button>}</div></>
}

function Patient(){
 const [page,go]=useState(0)
 const [data,set]=useState(null)
 const [message,notice]=useState('')
 const [busy,wait]=useState(false)
 const [edit,change]=useState(null)
 async function load(){
  const [me,doctors,visits,journal]=await Promise.all(['me','doctors','appointments','symptoms'].map(k=>api('/api/'+k)))
  set({me,doctors,visits,journal})
 }
 useEffect(()=>{load().catch(e=>notice(e.message))},[])
 async function run(path,method,body,next=page){
  if(busy)return
  wait(true)
  try{
   await api(path,method,body)
   if(path==='/api/logout'){location.reload();return}
   await load();change(null);go(next);notice('Modification enregistrée.')
  }catch(err){notice(err.message)}finally{wait(false)}
 }
 const future=v=>v.status!=='cancelled'&&Date.parse(v.appointment_date.replace(' ','T')+'Z')>Date.now()
 const appointment=v=><article key={v.id}><div><b>Dr {v.doctor.name}</b><p>{v.doctor.specialty} · {v.doctor.city}</p>{date(v.appointment_date)} UTC</div>
 <span>{v.status==='cancelled'?'Annulé':future(v)?v.status==='pending'?'En attente':'Confirmé':'Passé'}</span>
 {!demo&&future(v)&&<button className="link" onClick={()=>confirm('Annuler ce rendez-vous ?')&&run('/api/appointments/'+v.id,'DELETE')}>Annuler</button>}</article>
 const observation=item=><article key={item.id}><div><b>{item.name}</b><p>{item.date_recorded.slice(0,10)} · Intensité {severity[item.severity].toLowerCase()}</p>{item.description}</div>
 {!demo&&page===3&&<div><button className="link" onClick={()=>{change(item);scrollTo(0,0)}}>Modifier</button><button className="link" onClick={()=>confirm('Supprimer cette observation ?')&&run('/api/symptoms/'+item.id,'DELETE')}>Supprimer</button></div>}</article>
 return <main className="shell">
 <nav>{labels.map((label,i)=><button aria-current={page===i?'page':undefined} key={i} onClick={()=>{go(i);notice('');change(null)}}>{label}</button>)}
 <button onClick={()=>run('/api/logout','POST')}>Déconnexion</button></nav>
 <div className="content" aria-busy={busy}>
 {demo&&<small>Démo en lecture seule · Dossier fictif</small>}
 {message&&<p className="notice" role="status">{message}</p>}
 {!data?message?<button onClick={()=>location.reload()}>Recharger</button>:<p>Chargement du dossier…</p>:<>
 <h1>{page===0?'Bonjour, '+data.me.name.split(' ')[0]:labels[page]}</h1>
 {page===0&&<><section className="next"><h2>Prochaine consultation</h2>{data.visits.find(future)?appointment(data.visits.find(future)):<p>Aucun rendez-vous prévu.</p>}
 <button onClick={()=>go(1)}>Trouver un praticien</button></section>
 <section><h2>Dernières observations</h2>{data.journal.slice(0,3).map(observation)}<button className="link" onClick={()=>go(3)}>Ouvrir mon journal</button></section></>}
 {page===1&&<Directory doctors={data.doctors} run={run}/>}
 {page===2&&<><section><h2>À venir</h2>{data.visits.filter(future).map(appointment)}<button className="link" onClick={()=>go(1)}>Chercher un créneau</button></section>
 <section><h2>Historique</h2>{data.visits.filter(v=>!future(v)).reverse().map(appointment)}{data.visits.every(future)&&<p>Aucune consultation passée.</p>}</section></>}
 {page===3&&<><p>Vos observations personnelles ne constituent pas un diagnostic et ne remplacent pas une consultation.</p>
 {!demo&&<section><form className="stack" key={edit?.id||0} onSubmit={e=>{e.preventDefault();run('/api/symptoms'+(edit?'/'+edit.id:''),edit?'PUT':'POST',fields(e))}}>
 <label>Symptôme<input name="name" required defaultValue={edit?.name}/></label>
 <label>Intensité<select name="severity" defaultValue={edit?.severity}>{Object.entries(severity).map(([value,text])=><option key={value} value={value}>{text}</option>)}</select></label>
 <label>Date<input type="date" required name="date_recorded" defaultValue={edit?.date_recorded.slice(0,10)||new Date().toISOString().slice(0,10)}/></label>
 <label>Notes<textarea name="description" defaultValue={edit?.description}/></label>
 <button>{edit?'Enregistrer les modifications':'Ajouter au journal'}</button>
 {edit&&<button type="button" className="link" onClick={()=>change(null)}>Annuler</button>}</form></section>}
 <section><h2>Mes observations</h2>{data.journal.map(observation)}{!data.journal.length&&<p>Votre journal est vide.</p>}</section></>}
 {page===4&&<section><form className="stack" onSubmit={e=>{e.preventDefault();run('/api/me','PATCH',fields(e))}}>
 <label>Nom complet<input required readOnly={demo} defaultValue={data.me.name} name="name"/></label>
 <label>Adresse e-mail<input type="email" required readOnly={demo} defaultValue={data.me.email} name="email"/></label>
 {!demo&&<button>Enregistrer</button>}</form></section>}
 </>}
 </div></main>
}

createRoot(root).render(<><header><a href="/">✚ Salus</a><span>Espace patient</span></header>{auth?<Patient/>:<Guest/>}</>)
