/* ============================================================
   SHART dashboard — greeting, balance, my sharts tabs
   ============================================================ */
window.addEventListener("DOMContentLoaded",function(){
  if(!guardAuth("home"))return;
  renderDashboard();
});

async function renderDashboard(){
  const u=getCurrentUser();
  document.getElementById("greeting").textContent=greeting();
  document.getElementById("dashUser").textContent=u.username.toUpperCase();
  // Server is source of truth for coins: show cached value instantly,
  // then refresh from the ledger.
  const cached = (typeof getCachedBalance === "function") ? getCachedBalance() : null;
  document.getElementById("dashCoins").textContent=formatCoins(cached !== null ? cached : getBalance());
  try{
    const bal = await syncWalletFromServer();
    if (bal !== null) document.getElementById("dashCoins").textContent=formatCoins(bal);
  }catch(e){}

  // Shart tabs (scoped so they don't clash with the matchup tabs).
  const shartTabs=document.querySelectorAll("#shartTabs .tab");
  let active="created";
  shartTabs.forEach(function(t){
    t.addEventListener("click",function(){
      active=t.dataset.tab;
      shartTabs.forEach(function(x){x.classList.toggle("active",x===t);});
      renderList(active);
    });
  });
  // Server is source of truth for sharts: sync first so player-created
  // sharts show in the DB-backed list on every device.
  try{ await syncShartsFromServer(); }catch(e){}
  renderList(active);

  // Matchup tabs (Open / Results).
  const mxTabs=document.querySelectorAll("#matchupTabs .tab");
  currentMatchupFilter="open";
  mxTabs.forEach(function(t){
    t.addEventListener("click",function(){
      currentMatchupFilter=t.dataset.mtab;
      mxTabs.forEach(function(x){x.classList.toggle("active",x===t);});
      renderMatchupList(document.getElementById("matchupList"),currentMatchupFilter);
    });
  });
  // Root-admin sharts are server-rendered by dashboard.php (visible to ALL
  // users). Hydrate the JS cache from the public feed so betting works;
  // renderMatchupList() re-renders with live stats once loaded.
  if (typeof loadMatchups === "function") loadMatchups();
  else renderMatchupList(document.getElementById("matchupList"),currentMatchupFilter);
}

function renderList(filter){
  const u=getCurrentUser();const sharts=getSharts();
  const list=sharts.filter(function(s){
    const joinedEpic=inShart(s,u.username);
    if(filter==="created")return s.host===u.username;
    if(filter==="joined")return joinedEpic;
    if(filter==="completed")return joinedEpic&&(s.status==="SETTLED"||s.status==="CANCELLED");
    return false;
  });
  list.sort(function(a,b){return b.createdAt-a.createdAt;});

  const box=document.getElementById("shartList");
  if(!list.length){
    box.innerHTML='<div class="empty-state"><p>NO SHARTS HERE <span class="blink">▮</span></p><p class="dim">CREATE ONE OR JOIN WITH A CODE.</p><div class="empty-actions"><a class="btn btn-primary btn-sm" href="create.php">+ CREATE SHART</a><a class="btn btn-ghost btn-sm" href="shart.php">⌨ ENTER CODE</a></div></div>';
    return;
  }
  box.innerHTML=list.map(shartCard).join("");
}

function inShart(s,name){
  return Object.values(s.predictions||{}).some(function(arr){return arr.includes(name);});
}

function shartCard(s){
  const u=getCurrentUser();
  const {players,pool}=shartStats(s);
  let pick=null;
  for(const opt in (s.predictions||{})){
    if(s.predictions[opt].includes(u.username))pick=opt;
  }
  return '<div class="shart-card">'+
    '<div class="shart-card-top">'+badgeOf(s)+'<button class="copy-chip" data-copy="'+escapeHTML(s.code)+'" onclick="copyCodeFromCard(this)">'+escapeHTML(s.code)+' 📋</button></div>'+
    '<h3 class="shart-card-name">'+escapeHTML(s.name)+'</h3>'+
    '<p class="shart-card-question">'+escapeHTML(s.question)+'</p>'+
    '<div class="shart-card-stats"><span>🪙 '+formatCoins(s.entryCoins)+' ENTRY</span><span>👥 '+players+'/'+s.maxPlayers+'</span><span>🪙 '+formatCoins(pool)+' POOL</span></div>'+
    (pick?'<p class="shart-card-pick">YOUR PICK: '+escapeHTML(pick)+'</p>':'')+
    '<a class="btn btn-primary btn-sm btn-block" href="shart.php?code='+escapeHTML(s.code)+'">OPEN SHART ➜</a>'+
  '</div>';
}

function copyCodeFromCard(btn){
  const code=btn.getAttribute("data-copy");
  navigator.clipboard.writeText(code).catch(function(){});
  toast('CODE '+'<b>'+code+'</b> COPIED!','ok');
}