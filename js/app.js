/* ============================================================
   SHART core — storage, ledger, helpers, layout, toast, modal
   ============================================================ */
const LS={USER:"shart_currentUser",USERS:"shart_users",TX:"shart_transactions",SHARTS:"shart_data",MATCHUPS:"shart_matchups",CSRF:"shart_csrf"};

const LEDGER_LABELS={
  WELCOME_BONUS:"Welcome Bonus",
  SHART_ENTRY:"Shart Entry",
  SHART_WIN:"Shart Win",
  SHART_REFUND:"Shart Refund",
  REFERRAL_REWARD:"Referral Reward",
  SOCIAL_SHARE_REWARD:"Social Share Reward",
  DAILY_BONUS:"Daily Bonus",
  MATCHUP_STAKE:"Matchup Stake",
  MATCHUP_WIN:"Matchup Win",
  MATCHUP_REFUND:"Matchup Refund"
};

const VERIFY_META={
  automatic:{label:"AUTOMATIC",icon:"🟢"},
  host:{label:"HOST DECIDES",icon:"👑"},
  community:{label:"COMMUNITY CONSENSUS",icon:"👥"},
  evidence:{label:"EVIDENCE",icon:"📄"},
  multiple:{label:"MULTIPLE VERIFICATION",icon:"🔀"}
};

/* ---------- server sync (PHP sessions rule, localStorage is cache) ---------- */
function getCsrfToken(){return localStorage.getItem(LS.CSRF)||"";}
function setCsrfToken(token){
  if(typeof token==="string"&&token!=="")localStorage.setItem(LS.CSRF,token);
}
async function apiPost(path, data, signal) {
  const headers={'Content-Type':'application/json'};
  const csrf=getCsrfToken();
  if(csrf)headers['X-CSRF-TOKEN']=csrf;
  const options={
    method: 'POST',
    headers: headers,
    credentials: 'same-origin',
    body: JSON.stringify(data || {})
  };
  if(signal)options.signal=signal;
  const res = await fetch(path, options);
  let body = null;
  try { body = await res.json(); } catch (e) { body = { ok: false, error: 'SERVER ERROR.' }; }
  if (!res.ok && body && body.ok !== false) body = { ok: false, error: 'REQUEST FAILED (' + res.status + ').' };
  return { status: res.status, body: body };
}

/* Ask the server who is logged in (PHP session). Null = logged out. */
async function serverMe() {
  try {
    const r = await apiPost('api/auth.php', { action: 'me' });
    if (r.body && r.body.ok && r.body.user) return { user: r.body.user, balance: r.body.balance };
  } catch (e) {}
  return null;
}

/* Pull my sharts from the server into the local cache. Returns the list. */
async function syncShartsFromServer() {
  try {
    const r = await apiPost('api/sharts.php', { action: 'list' });
    if (r.body && r.body.ok && Array.isArray(r.body.sharts)) {
      saveSharts(r.body.sharts);
      if (typeof r.body.balance === 'number') setCachedBalance(r.body.balance);
      return r.body.sharts;
    }
  } catch (e) {}
  return getSharts();
}

/* Pull balance + recent transactions from the server ledger. */
async function syncWalletFromServer() {
  try {
    const r = await apiPost('api/wallet.php', { action: 'balance' });
    if (r.body && r.body.ok) {
      if (typeof r.body.balance === 'number') setCachedBalance(r.body.balance);
      if (Array.isArray(r.body.transactions)) {
        saveTransactions(r.body.transactions.map(function (t) {
          return { id: t.id, type: t.type, label: t.label, amount: Number(t.amount), ts: t.created_at ? Date.parse(t.created_at) : Date.now() };
        }));
      }
      return r.body.balance;
    }
  } catch (e) {}
  return null;
}

/* Server balance cache (display only — server SUM is truth on next sync). */
function getCachedBalance() {
  try {
    const v = localStorage.getItem('shart_server_balance');
    return v === null ? null : Number(v);
  } catch (e) { return null; }
}
function setCachedBalance(n) {
  try { localStorage.setItem('shart_server_balance', String(Number(n))); } catch (e) {}
}

/* ---------- storage (local display cache) ---------- */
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

/* ---------- matchups (admin fixed-odds bets · server-backed) ----------
   Canonical store lives in js/matchup.js (loaded AFTER this file on
   index.php + dashboard.php). Only helpers NOT defined there stay here. */
function saveMatchups(m){lsSet(LS.MATCHUPS,m);}
function matchupStats(m){
  // Prefer server-computed per-side counts when present (public API feed).
  if (m && m.stats && Array.isArray(m.stats.sides) && m.stats.sides.length === 2) {
    var s0 = m.stats.sides[0] || {stakers:0, stake:0};
    var s1 = m.stats.sides[1] || {stakers:0, stake:0};
    var t0 = Number(s0.stake||0), t1 = Number(s1.stake||0);
    var c0 = Number(s0.stakers||0), c1 = Number(s1.stakers||0);
    return {sides:[{stakers:c0,stake:t0},{stakers:c1,stake:t1}],totalStake:t0+t1,totalStakers:c0+c1};
  }
  // Count stakers per side + total staked per side from m.bets = {username:{side,stake}}.
  const sides=[{stakers:0,stake:0},{stakers:0,stake:0}];
  Object.keys(m.bets||{}).forEach(function(u){
    const b=m.bets[u];if(!b||b.side==null)return;
    if(sides[b.side]){sides[b.side].stakers++;sides[b.side].stake+=Number(b.stake||0);}
  });
  const totalStake=sides[0].stake+sides[1].stake;
  const totalStakers=sides[0].stakers+sides[1].stakers;
  return {sides:sides,totalStake:totalStake,totalStakers:totalStakers};
}
function myMatchupBet(m,u){return (m.bets&&m.bets[u])?m.bets[u]:null;}
function isAdmin(){
  const u=getCurrentUser();
  return !!(u&&u.role==="admin");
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
  return location.origin+parts.join("/")+"/shart.php?code="+encodeURIComponent(code);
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
      '<a class="brand" href="dashboard.php">SHART<span class="brand-dot">_</span></a>'+
      '<nav class="topnav-links">'+
        '<a href="dashboard.php" class="'+(active==="home"?"active":"")+'">HOME</a>'+
        '<a href="dashboard.php#sharts" class="'+(active==="sharts"?"active":"")+'">MY SHARTS</a>'+
        '<a href="create.php" class="'+(active==="create"?"active":"")+'">+ CREATE</a>'+
        '<a href="earn.php" class="'+(active==="earn"?"active":"")+'">EARN</a>'+
        '<a href="profile.php" class="'+(active==="profile"?"active":"")+'">PROFILE</a>'+
      '</nav>'+
      '<a href="profile.php" class="top-coin">'+coin+'</a>'+
    '</div>';
  }
  const bottom=document.getElementById("bottomnav");
  if(bottom){
    bottom.innerHTML=
      '<a class="bn-item '+(active==="home"?"active":"")+'" href="dashboard.php"><span class="bn-ic">🏠</span>HOME</a>'+
      '<a class="bn-item '+(active==="sharts"?"active":"")+'" href="dashboard.php#sharts"><span class="bn-ic">📋</span>SHARTS</a>'+
      '<a class="bn-item bn-plus" href="create.php"><span class="bn-ic">+</span>NEW</a>'+
      '<a class="bn-item '+(active==="earn"?"active":"")+'" href="earn.php"><span class="bn-ic">🪙</span>EARN</a>'+
      '<a class="bn-item '+(active==="profile"?"active":"")+'" href="profile.php"><span class="bn-ic">👾</span>PROFILE</a>';
  }
}
function guardAuth(active){
  if(!isAuthed()){
    location.href="login.php?next="+encodeURIComponent(location.pathname+location.search);
    return false;
  }
  injectLayout(active||"home");
  return true;
}
function paintCoinPills(bal){
  const txt=formatCoins(bal);
  document.querySelectorAll(".coin-pill b").forEach(function(b){b.textContent=txt;});
  ["dashCoins","earnBalance","profileCoins"].forEach(function(id){
    const el=document.getElementById(id);
    if(el)el.textContent=txt;
  });
}
function refreshCoinPills(){
  let bal=getBalance();
  try{
    const cached=(typeof getCachedBalance==="function")?getCachedBalance():null;
    if(cached!==null&&cached!==undefined)bal=cached;
  }catch(e){}
  paintCoinPills(bal);
  try{
    if(typeof syncWalletFromServer==="function"){
      syncWalletFromServer().then(function(serverBal){
        if(serverBal===null||serverBal===undefined)return;
        paintCoinPills(serverBal);
      }).catch(function(){});
    }
  }catch(e){}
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
    try{apiPost("api/wallet.php",{action:"share"}).then(function(r){if(r.body&&typeof r.body.balance==="number"){setCachedBalance(r.body.balance);try{syncWalletFromServer();}catch(e){}refreshCoinPills();}}).catch(function(){});}catch(e){}
    refreshCoinPills();
    toast("<b>+50 🪙</b> SHARE REWARD EARNED!","ok");
  }
}

/* ---------- theme: light / dark / system ---------- */
const THEME_KEY="shart_theme";
const THEME_ORDER=["light","dark","system"];
const THEME_META={
  light:{icon:"☀️",label:"LIGHT",color:"#f3f1e7"},
  dark:{icon:"🌙",label:"DARK",color:"#101010"},
  system:{icon:"🖥️",label:"SYSTEM",color:"#101010"}
};
function getThemePref(){try{return localStorage.getItem(THEME_KEY)||"system";}catch(e){return"system";}}
function systemPrefersLight(){return !!(window.matchMedia&&window.matchMedia("(prefers-color-scheme: light)").matches);}
function resolveTheme(pref){return pref==="system"?(systemPrefersLight()?"light":"dark"):(pref==="light"?"light":"dark");}
function setThemePref(pref){try{localStorage.setItem(THEME_KEY,pref);}catch(e){}}
function updateThemeUI(pref){
  const meta=THEME_META[pref]||THEME_META.system;
  const btn=document.getElementById("themeToggle");
  if(btn){
    const ic=btn.querySelector(".tt-icon");if(ic)ic.textContent=meta.icon;
    const lb=btn.querySelector(".tt-label");if(lb)lb.textContent=meta.label;
    btn.setAttribute("title","THEME: "+meta.label+" — CLICK TO CHANGE");
    btn.setAttribute("aria-label","Theme: "+meta.label+". Click to change.");
  }
  const m=document.querySelector('meta[name="theme-color"]');if(m)m.setAttribute("content",meta.color);
}
function applyTheme(){
  const pref=getThemePref();
  const resolved=resolveTheme(pref);
  const root=document.documentElement;
  root.setAttribute("data-theme",resolved);
  root.setAttribute("data-theme-pref",pref);
  updateThemeUI(pref);
}
function setTheme(pref){
  if(THEME_ORDER.indexOf(pref)<0)pref="system";
  setThemePref(pref);
  applyTheme();
}
function cycleTheme(){
  const cur=getThemePref();
  const next=THEME_ORDER[(THEME_ORDER.indexOf(cur)+1)%THEME_ORDER.length];
  setTheme(next);
  const meta=THEME_META[next];
  if(typeof toast==="function")toast("THEME: <b>"+meta.label+"</b> "+meta.icon,"info");
}
function ensureThemeToggle(){
  if(document.getElementById("themeToggle"))return;
  const btn=document.createElement("button");
  btn.type="button";btn.id="themeToggle";btn.className="theme-toggle";
  btn.innerHTML='<span class="tt-icon">🖥️</span><span class="tt-label">SYSTEM</span>';
  btn.addEventListener("click",cycleTheme);
  document.body.appendChild(btn);
}
function initTheme(){
  ensureThemeToggle();
  applyTheme();
  const mq=window.matchMedia?window.matchMedia("(prefers-color-scheme: light)"):null;
  if(mq){
    const onchange=function(){if(getThemePref()==="system")applyTheme();};
    if(mq.addEventListener)mq.addEventListener("change",onchange);
    else if(mq.addListener)mq.addListener(onchange);
  }
}
if(document.readyState==="loading"){window.addEventListener("DOMContentLoaded",initTheme);}
else{initTheme();}
