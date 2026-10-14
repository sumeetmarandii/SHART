/* ============================================================
   SHART matchups — admin-created fixed-odds bets (e.g. sports)
   Created by the root admin. Users stake on either side at odds
   fixed by the admin. Payout = FLOOR(stake * odds) on the winning
   side. Visible on index.php (landing) and dashboard.php.
   ------------------------------------------------------------
   Data model (localStorage key "shart_matchups"):
     {
       id, code, title, category, note,
       status: "OPEN" | "LOCKED" | "SETTLED" | "CANCELLED",
       stakeMin, deadline (ms|null), createdAt,
       options: [{label, odds}, {label, odds}],   // exactly 2 sides
       bets: { username: {side, stake, payout?} }, // one bet per user
       resultSide (0|1|null), settledAt (ms|null)
     }
   ============================================================ */
const MATCHUP_CATEGORIES=["🏏 Cricket","⚽ Football","🏀 Basketball","🎮 Esports","🎲 Other"];

/* ---------- matchups store (server-backed for public sharts) ---------- */
let _matchupsCache = [];
let _matchupsLoaded = false;

async function loadMatchups() {
  try {
    const res = await fetch('admin/api/matchups.php');
    if (!res.ok) throw new Error('HTTP ' + res.status);
    const data = await res.json();
    _matchupsCache = (data.matchups || []).map(normalizeServerMatchup);
    // Regular users only see public (admin_only = 0) sharts.
    // Admin-sharts (admin_only = 1) are hidden; they're still visible via the admin panel.
    _matchupsCache = _matchupsCache.filter(function (m) { return Number(m.admin_only) !== 1; });
    _matchupsCache.forEach(function (m) { m._createdBy = m.created_by_name || 'root'; });
    _matchupsLoaded = true;
  } catch (e) {
    // Offline / fetch failed — fall back to whatever is in localStorage.
    _matchupsCache = lsGet(LS.MATCHUPS, []).map(function (m) { m._createdBy = m.createdBy || 'unknown'; return m; });
    _matchupsLoaded = true;
  }
  refreshMatchupViews();
  return _matchupsCache;
}

/* Server rows already carry options[]/stats — but older cached rows or
   raw DB rows may not. Normalize so matchupCard() never crashes. */
function normalizeServerMatchup(m) {
  if (!m) return m;
  if (!Array.isArray(m.options)) {
    m.options = [
      { label: m.opt_0_label || 'Side 1', odds: Number(m.opt_0_odds || 1.90) },
      { label: m.opt_1_label || 'Side 2', odds: Number(m.opt_1_odds || 2.10) }
    ];
  }
  if (m.stakeMin == null && m.stake_min != null) m.stakeMin = Number(m.stake_min);
  if (m.resultSide == null && m.result_side != null) m.resultSide = Number(m.result_side);
  if (!m.bets) m.bets = {};
  return m;
}

function getMatchups() {
  if (_matchupsCache.length === 0 && !_matchupsLoaded) loadMatchups().then(function(){}); // warm cache
  return _matchupsCache.slice();
}

function getMatchup(id) {
  const list = getMatchups();
  // eslint-disable-next-line eqeqeq
  return list.find(function (m) { return m.id == id || m.code == id; }) || null;
}



/* ---------- render helpers ---------- */
function matchupBadge(m){
  if(m.status==="CANCELLED")return'<span class="badge badge-danger">🔴 CANCELLED</span>';
  if(m.status==="SETTLED")return'<span class="badge badge-win">🏆 SETTLED</span>';
  if(m.status==="LOCKED")return'<span class="badge badge-locked">🔒 LOCKED</span>';
  return'<span class="badge badge-open">🟢 OPEN</span>';
}
function oddsTag(odds){return'<span class="mx-odds">×'+Number(odds).toFixed(2)+'</span>';}
function matchupDeadline(m){
  if(!m.deadline)return'⏰ NO DEADLINE';
  return'⏰ '+formatDate(m.deadline);
}

/* One matchup card. `interactive` = user is logged in and can bet. */
function matchupCard(m,interactive){
  const u=getCurrentUser();
  const stats=matchupStats(m);
  const myBet=u?myMatchupBet(m,u.username):null;
  const locked=(m.status!=="OPEN");
  const settled=(m.status==="SETTLED");
  const cancelled=(m.status==="CANCELLED");

  let sides=m.options.map(function(opt,i){
    const st=stats.sides[i]||{stakers:0,stake:0};
    const mine=myBet&&myBet.side===i;
    const win=settled&&m.resultSide===i;
    let cls="mx-side"+(mine?" picked":"")+(win?" winner":"");
    const youTag=mine?'<span class="mx-you">▶ YOUR BET</span>':'';
    const winTag=win?'<span class="mx-win">🏆 WINNER</span>':'';
    return '<button type="button" class="'+cls+'" '+(locked||!interactive?"disabled":"")+
      ' onclick="openMatchupBet(\''+m.id+'\','+i+')">'+
      '<span class="mx-side-label">'+escapeHTML(opt.label)+'</span>'+
      oddsTag(opt.odds)+
      '<span class="mx-side-meta">👥 '+st.stakers+' · 🪙 '+formatCoins(st.stake)+'</span>'+
      youTag+winTag+
    '</button>';
  }).join("");

  let resultHtml="";
  if(settled){
    const winOpt=m.options[m.resultSide];
    const winners=Object.keys(m.bets).filter(function(n){return m.bets[n].side===m.resultSide;});
    const youWon=myBet&&myBet.side===m.resultSide;
    resultHtml='<div class="mx-result'+(youWon?" mx-result-win":"")+'">'+
      '<p class="mx-result-line">WINNER: <b>'+escapeHTML(winOpt.label)+'</b></p>'+
      (myBet?(youWon?
        '<p class="mx-you-won">YOU WON +🪙 '+formatCoins(myBet.payout||0)+' 🎉</p>':
        '<p class="mx-you-lost">NO WIN THIS TIME. 😐</p>'):'')+
    '</div>';
  }else if(cancelled){
    resultHtml='<div class="mx-result mx-result-cancelled"><p class="mx-result-line">🔴 MATCHUP CANCELLED — STAKES REFUNDED.</p></div>';
  }

  return '<div class="card mx-card" data-matchup="'+m.id+'">'+
    '<div class="mx-head">'+
      '<div class="mx-head-left">'+matchupBadge(m)+'<span class="mx-cat">'+escapeHTML(m.category)+'</span></div>'+
      '<span class="mx-code">'+escapeHTML(m.code)+'</span>'+
    '</div>'+
    '<h3 class="mx-title">'+escapeHTML(m.title)+'</h3>'+
    (m.note?'<p class="mx-note">'+escapeHTML(m.note)+'</p>':'')+
    '<p class="mx-deadline">'+matchupDeadline(m)+' · MIN STAKE 🪙 '+formatCoins(m.stakeMin)+'</p>'+
    '<div class="mx-sides">'+sides+'</div>'+
    (myBet&&!settled&&!cancelled?'<p class="mx-yourbet">YOUR BET: <b>'+escapeHTML(m.options[myBet.side].label)+'</b> · 🪙 '+formatCoins(myBet.stake)+'</p>':'')+
    (interactive&&!locked?'<p class="mx-hint">PICK A SIDE TO PLACE / CHANGE YOUR BET.</p>':'')+
    resultHtml+
  '</div>';
}

/* Render a list of matchups into a container element. */
function renderMatchupList(container,filter){
  if(!container)return;
  // Don't wipe server-rendered (PHP) cards until the async feed has loaded.
  // Otherwise the landing/dashboard would flash "NO MATCHUPS YET" even when
  // the root admin has public sharts in the DB.
  if(!_matchupsLoaded && container.querySelector('[data-matchup]'))return;
  const all=getMatchups();
  const u=getCurrentUser();
  const interactive=!!u;
  let list=all.slice();
  if(filter==="open")list=list.filter(function(m){return m.status==="OPEN";});
  else if(filter==="settled")list=list.filter(function(m){return m.status==="SETTLED"||m.status==="CANCELLED";});
  list.sort(function(a,b){return (b.createdAt||0)-(a.createdAt||0);});
  if(!list.length){
    container.innerHTML='<div class="empty-state"><p>NO MATCHUPS YET <span class="blink">▮</span></p><p class="dim">THE ADMIN WILL POST TOURNAMENT BETS HERE.</p></div>';
    return;
  }
  container.innerHTML=list.map(function(m){return matchupCard(m,interactive);}).join("");
}


/* ---------- betting flow (user) ---------- */
async function openMatchupBet(matchupId,side){
  if(!isAuthed()){location.href="login.php?next="+encodeURIComponent(location.pathname+location.search);return;}
  const m=getMatchup(matchupId);
  if(!m||m.status!=="OPEN")return;
  const u=getCurrentUser();
  const opt=m.options[side];
  const prev=myMatchupBet(m,u.username);
  const bal=getBalance();

  const confirmed=await openModal({
    title:prev?"CHANGE YOUR BET?":"PLACE YOUR BET",
    bodyHtml:'<p>'+escapeHTML(m.title)+'</p>'+
      '<p>SIDE: <b class="highlight">'+escapeHTML(opt.label)+'</b> '+oddsTag(opt.odds)+'</p>'+
      '<div class="modal-field"><label class="field"><span class="field-label">STAKE (MIN 🪙 '+formatCoins(m.stakeMin)+')</span>'+
      '<input id="mxStakeInput" class="field-input" type="number" min="'+m.stakeMin+'" step="25" value="'+(prev?prev.stake:m.stakeMin)+'"/></label></div>'+
      '<p class="dim">POTENTIAL PAYOUT: 🪙 <b id="mxPayoutPreview">'+formatCoins(Math.floor((prev?prev.stake:m.stakeMin)*opt.odds))+'</b></p>'+
      '<p class="dim">YOUR BALANCE: 🪙 '+formatCoins(bal)+'</p>'+
      (prev?'<p class="dim">CURRENT BET: '+escapeHTML(m.options[prev.side].label)+' · 🪙 '+formatCoins(prev.stake)+'</p>':''),
    actions:[{label:prev?"UPDATE BET":"PLACE BET",value:"ok",primary:true}]
  });
  if(confirmed!=="ok")return;

  const input=document.getElementById("mxStakeInput");
  const stake=parseInt(input?input.value:m.stakeMin,10);
  if(!(stake>=m.stakeMin)){toast("STAKE MUST BE AT LEAST 🪙 "+formatCoins(m.stakeMin)+".","err");return;}

  // If changing an existing bet, only the difference is charged (switching side is free).
  const alreadyPaid=prev?prev.stake:0;
  const delta=stake-alreadyPaid;
  if(delta>0&&getBalance()<delta){toast("NOT ENOUGH COINS — HEAD TO EARN.","err");return;}

  const matchups=getMatchups();
  const target=matchups.find(function(x){return x.id===matchupId;});
  if(!target)return;
  if(!target.bets)target.bets={};
  target.bets[u.username]={side:side,stake:stake,payout:null};
  saveMatchups(matchups);

  if(delta>0){
    addTransaction("MATCHUP_STAKE",LEDGER_LABELS.MATCHUP_STAKE+" ("+target.code+" · +"+(delta)+")",-delta);
  }else if(delta<0){
    // Reduced the stake — refund the difference.
    addTransaction("MATCHUP_REFUND",LEDGER_LABELS.MATCHUP_REFUND+" ("+target.code+" · -"+(alreadyPaid-stake)+")",alreadyPaid-stake);
  }
  refreshCoinPills();
  toast(prev?"BET UPDATED! "+escapeHTML(opt.label):"BET PLACED! "+escapeHTML(opt.label)+" 🪙 "+formatCoins(stake),"ok");
  refreshMatchupViews();
}

/* ---------- settlement helpers (admin panel will call these) ---------- */
/* Payout winners of a settled matchup: FLOOR(stake * odds). Returns credits. */
function computeMatchupPayouts(m,resultSide){
  const odds=m.options[resultSide].odds;
  const payouts={};
  Object.keys(m.bets||{}).forEach(function(name){
    const b=m.bets[name];
    payouts[name]=(b.side===resultSide)?Math.floor(b.stake*odds):null;
  });
  return payouts;
}

/* Admin: lock a matchup (freeze betting). */
function lockMatchup(id){
  const list=getMatchups();
  const m=list.find(function(x){return x.id===id;});
  if(!m||m.status!=="OPEN")return false;
  m.status="LOCKED";saveMatchups(list);refreshMatchupViews();return true;
}

/* Admin: settle with a winning side (0|1). Credits winners in the ledger. */
function settleMatchup(id,resultSide){
  const list=getMatchups();
  const m=list.find(function(x){return x.id===id;});
  if(!m||(m.status!=="OPEN"&&m.status!=="LOCKED"))return false;
  const payouts=computeMatchupPayouts(m,resultSide);
  Object.keys(m.bets).forEach(function(name){
    m.bets[name].payout=payouts[name];
  });
  m.status="SETTLED";m.resultSide=resultSide;m.settledAt=Date.now();
  saveMatchups(list);
  // Credit the current user if they won (per-user ledger in the PHP backend).
  const u=getCurrentUser();
  if(u&&m.bets[u.username]&&m.bets[u.username].payout){
    addTransaction("MATCHUP_WIN",LEDGER_LABELS.MATCHUP_WIN+" ("+m.code+")",m.bets[u.username].payout);
    refreshCoinPills();
  }
  refreshMatchupViews();
  return true;
}

/* Admin: cancel a matchup and refund all stakes. */
function cancelMatchup(id){
  const list=getMatchups();
  const m=list.find(function(x){return x.id===id;});
  if(!m||(m.status!=="OPEN"&&m.status!=="LOCKED"))return false;
  const u=getCurrentUser();
  if(u&&m.bets[u.username]){
    addTransaction("MATCHUP_REFUND",LEDGER_LABELS.MATCHUP_REFUND+" ("+m.code+")",m.bets[u.username].stake);
    refreshCoinPills();
  }
  m.status="CANCELLED";m.settledAt=Date.now();
  saveMatchups(list);refreshMatchupViews();return true;
}

/* Admin: create a matchup. data={title,category,note,stakeMin,deadline,options:[{label,odds},{label,odds}]} */
function createMatchup(data){
  const chars="ABCDEFGHJKLMNPQRSTUVWXYZ23456789";
  let code;
  do{code="";for(let i=0;i<6;i++)code+=chars[Math.floor(Math.random()*chars.length)];}
  while(getMatchups().some(function(x){return x.code===code;}));
  const u=getCurrentUser();
  const m={
    id:code,code:code,title:data.title,category:data.category||MATCHUP_CATEGORIES[0],
    note:data.note||null,status:"OPEN",stakeMin:data.stakeMin||25,
    deadline:data.deadline||null,createdAt:Date.now(),createdBy:u?u.username:"admin",
    options:[{label:data.options[0].label,odds:Number(data.options[0].odds)},
             {label:data.options[1].label,odds:Number(data.options[1].odds)}],
    bets:{},resultSide:null,settledAt:null
  };
  const list=getMatchups();list.push(m);saveMatchups(list);refreshMatchupViews();
  return m;
}

/* ---------- shared view refresh ---------- */
function refreshMatchupViews(){
  const dash=document.getElementById("matchupList");
  if(dash)renderMatchupList(dash,currentMatchupFilter||"open");
  const land=document.getElementById("landingMatchupList");
  if(land)renderMatchupList(land,"open");
}
var currentMatchupFilter="open";

