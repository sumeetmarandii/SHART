/* ============================================================
   SHART core — storage, ledger, helpers, layout, toast, modal
   ============================================================ */
const LS={USER:"shart_currentUser",USERS:"shart_users",TX:"shart_transactions",SHARTS:"shart_data",SEED:"shart_seed_v1"};

const LEDGER_LABELS={
  WELCOME_BONUS:"Welcome Bonus",
  SHART_ENTRY:"Shart Entry",
  SHART_WIN:"Shart Win",
  SHART_REFUND:"Shart Refund",
  REFERRAL_REWARD:"Referral Reward",
  SOCIAL_SHARE_REWARD:"Social Share Reward",
  DAILY_BONUS:"Daily Bonus"
};

const VERIFY_META={
  automatic:{label:"AUTOMATIC",icon:"🟢"},
  host:{label:"HOST DECIDES",icon:"👑"},
  community:{label:"COMMUNITY CONSENSUS",icon:"👥"},
  evidence:{label:"EVIDENCE",icon:"📄"},
  multiple:{label:"MULTIPLE VERIFICATION",icon:"🔀"}
};

/* ---------- storage ---------- */
function lsGet(k,f){try{const v=localStorage.getItem(k);return v===null?f:JSON.parse(v);}catch(e){return f;}}
function lsSet(k,v){localStorage.setItem(k,JSON.stringify(v));}
function getUsers(){return lsGet(LS.USERS,{});}
function setUsers(u){lsSet(LS.USERS,u);}
function getCurrentUser(){return lsGet(LS.USER,null);}
function setCurrentUser(u){lsSet(LS.USER,u);}
function isAuthed(){return getCurrentUser()!==null;}
function getTransactions(){return lsGet(LS.TX,[]);}
function saveTransactions(t){lsSet(LS.TX,t);}
function addTransaction(type,label,amount){
  const t=getTransactions();
  t.unshift({id:Date.now()+Math.floor(Math.random()*999),type,label,amount,ts:Date.now()});
  saveTransactions(t);
  return t;
}
function getBalance(){return getTransactions().reduce((s,t)=>s+Number(t.amount||0),0);}
function getSharts(){return lsGet(LS.SHARTS,[]);}
function saveSharts(s){lsSet(LS.SHARTS,s);}
function shartStats(s){
  const players=Object.values(s.predictions||{}).reduce((n,a)=>n+a.length,0);
  return {players,pool:s.entryCoins*players};
}

/* ---------- seed demo ---------- */
function seedDemo(){
  if(lsGet(LS.SEED,false))return;
  const demo={
    code:"X7K92P",
    name:"India vs Australia",
    question:"Who will win?",
    options:["India 🇮🇳","Australia 🇦🇺"],
    entryCoins:100,maxPlayers:10,deadline:null,
    location:"Sydney Cricket Ground",
    verification:"automatic",status:"OPEN",host:"player01",
    createdAt:Date.now()-86400000,
    predictions:{"India 🇮🇳":["player01","rocky_fan","neon_trex"],"Australia 🇦🇺":["zulu_war","mango_loco","tiki_taka","kaboom99"]},
    result:null,winners:[],payouts:{},settledAt:null
  };
  const sharts=getSharts();sharts.push(demo);saveSharts(sharts);
  lsSet(LS.SEED,true);
}

/* ---------- helpers ---------- */
function escapeHTML(str){
  return String(str==null?"":str).replace(/[&<>"']/g,c=>({"&":"&amp;","<":"&lt;",">":"&gt;",'"':"&quot;","'":"&#39;"}[c]));
}
function formatCoins(n){return Number(n||0).toLocaleString("en-US");}
function formatDate(ts){
  if(!ts)return"—";
  const d=new Date(ts),p=n=>String(n).padStart(2,"0");
  return p(d.getDate())+"/"+p(d.getMonth()+1)+"/"+d.getFullYear()+" "+p(d.getHours())+":"+p(d.getMinutes());
}
function todayKey(){return new Date().toISOString().slice(0,10);}
function urlParam(name){return new URLSearchParams(location.search).get(name);}
function generateCode(){
  const chars="ABCDEFGHJKLMNPQRSTUVWXYZ23456789";
  let code;
  do{
    code="";
    for(let i=0;i<5;i++)code+=chars[Math.floor(Math.random()*chars.length)];
  }while(getSharts().some(s=>s.code===code));
  return code;
}
function buildLink(code){
  const parts=location.pathname.split("/");parts.pop();
  return location.origin+parts.join("/")+"/shart.html?code="+encodeURIComponent(code);
}
function greeting(){
  const h=new Date().getHours();
  if(h<5)return"UP LATE!";
  if(h<12)return"GOOD MORNING!";
  if(h<17)return"GOOD AFTERNOON!";
  if(h<21)return"GOOD EVENING!";
  return"GOOD NIGHT!";
}
function badgeOf(s){
  if(s.status==="CANCELLED")return'<span class="badge badge-danger">🔴 CANCELLED</span>';
  if(s.status==="SETTLED")return'<span class="badge badge-win">🏆 SETTLED</span>';
  if(s.status==="LOCKED")return'<span class="badge badge-locked">🔒 LOCKED</span>';
  const {players}=shartStats(s);
  if(players>=s.maxPlayers)return'<span class="badge badge-full">🟡 FULL</span>';
  return'<span class="badge badge-open">🟢 OPEN</span>';
}
/* ---------- layout injection, toast, modal, share ---------- */
function injectLayout(active){
  const top=document.getElementById("topnav");
  if(top){
    const coin='<div class="coin-pill"><span>🪙</span><b>'+formatCoins(getBalance())+'</b></div>';
    top.innerHTML='<div class="topnav-inner">'+
      '<a class="brand" href="dashboard.html">SHART<span class="brand-dot">_</span></a>'+
      '<nav class="topnav-links">'+
        '<a href="dashboard.html" class="'+(active==="home"?"active":"")+'">HOME</a>'+
        '<a href="dashboard.html#sharts" class="'+(active==="sharts"?"active":"")+'">MY SHARTS</a>'+
        '<a href="create.html" class="'+(active==="create"?"active":"")+'">+ CREATE</a>'+
        '<a href="earn.html" class="'+(active==="earn"?"active":"")+'">EARN</a>'+
        '<a href="profile.html" class="'+(active==="profile"?"active":"")+'">PROFILE</a>'+
      '</nav>'+
      '<a href="profile.html" class="top-coin">'+coin+'</a>'+
    '</div>';
  }
  const bottom=document.getElementById("bottomnav");
  if(bottom){
    bottom.innerHTML=
      '<a class="bn-item '+(active==="home"?"active":"")+'" href="dashboard.html"><span class="bn-ic">🏠</span>HOME</a>'+
      '<a class="bn-item '+(active==="sharts"?"active":"")+'" href="dashboard.html#sharts"><span class="bn-ic">📋</span>SHARTS</a>'+
      '<a class="bn-item bn-plus" href="create.html"><span class="bn-ic">+</span>NEW</a>'+
      '<a class="bn-item '+(active==="earn"?"active":"")+'" href="earn.html"><span class="bn-ic">🪙</span>EARN</a>'+
      '<a class="bn-item '+(active==="profile"?"active":"")+'" href="profile.html"><span class="bn-ic">👾</span>PROFILE</a>';
  }
}
function guardAuth(active){
  if(!isAuthed()){
    location.href="login.html?next="+encodeURIComponent(location.pathname+location.search);
    return false;
  }
  injectLayout(active||"home");
  return true;
}
function refreshCoinPills(){
  const bal=formatCoins(getBalance());
  document.querySelectorAll(".coin-pill b").forEach(function(b){b.textContent=bal;});
  const cs=document.getElementById("dashCoins");if(cs)cs.textContent=bal;
  const es=document.getElementById("earnBalance");if(es)es.textContent=bal;
  const ps=document.getElementById("profileCoins");if(ps)ps.textContent=bal;
}

function toast(msg,type){
  type=type||"info";
  let root=document.getElementById("toastRoot");
  if(!root){
    root=document.createElement("div");root.id="toastRoot";
    document.body.appendChild(root);
  }
  const el=document.createElement("div");
  el.className="toast toast-"+type;
  el.innerHTML=msg;
  root.appendChild(el);
  requestAnimationFrame(function(){el.classList.add("show");});
  setTimeout(function(){el.classList.remove("show");setTimeout(function(){el.remove();},400);},2600);
}

/* modal — resolves with action value, "" for BACK, null on backdrop */
function openModal(opts){
  return new Promise(function(resolve){
    const backdrop=document.createElement("div");
    backdrop.className="modal-backdrop";
    const actions=(opts.actions||[]).map(function(a){
      return '<button class="btn '+(a.primary?"btn-primary":a.danger?"btn-danger":"btn-secondary")+'" data-val="'+String(a.value)+'">'+a.label+'</button>';
    }).join("");
    backdrop.innerHTML='<div class="modal" role="dialog" aria-modal="true">'+
      '<h2 class="modal-title">'+opts.title+'</h2>'+
      (opts.bodyHtml?'<div class="modal-body">'+opts.bodyHtml+'</div>':'')+
      '<div class="modal-actions">'+actions+
        '<button class="btn btn-ghost" data-val="__back">BACK</button>'+
      '</div></div>';
    document.body.appendChild(backdrop);
    requestAnimationFrame(function(){backdrop.classList.add("show");});
    function close(v){
      backdrop.classList.remove("show");
      setTimeout(function(){backdrop.remove();},200);
      resolve(v);
    }
    backdrop.addEventListener("click",function(e){
      if(e.target===backdrop){close(null);return;}
      const b=e.target.closest("[data-val]");
      if(b)close(b.getAttribute("data-val"));
    });
  });
}

/* ---------- share ---------- */
async function shareShart(code,label){
  const link=buildLink(code);
  const payload=label?label+" — "+link:"JOIN MY SHART 📢 "+link;
  let shared=false;
  if(navigator.share){
    try{await navigator.share({title:"SHART",text:payload});shared=true;}catch(e){}
  }
  if(!shared){
    try{await navigator.clipboard.writeText(payload);}catch(e){}
    toast("SHART LINK COPIED TO CLIPBOARD!","info");
  }
  if(label){
    addTransaction("SOCIAL_SHARE_REWARD",LEDGER_LABELS.SOCIAL_SHARE_REWARD+" (+50)",50);
    refreshCoinPills();
    toast("<b>+50 🪙</b> SHARE REWARD EARNED!","ok");
  }
}