/* ============================================================
   SHART dashboard — greeting, balance, my sharts tabs
   ============================================================ */
window.addEventListener("DOMContentLoaded",function(){
  seedDemo();
  if(!guardAuth("home"))return;
  renderDashboard();
});

function renderDashboard(){
  const u=getCurrentUser();
  document.getElementById("greeting").textContent=greeting();
  document.getElementById("dashUser").textContent=u.username.toUpperCase();
  document.getElementById("dashCoins").textContent=formatCoins(getBalance());

  let active="created";
  const tabs=document.querySelectorAll(".tab");
  tabs.forEach(function(t){
    t.addEventListener("click",function(){
      active=t.dataset.tab;
      tabs.forEach(function(x){x.classList.toggle("active",x===t);});
      renderList(active);
    });
  });
  renderList(active);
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
    box.innerHTML='<div class="empty-state"><p>NO SHARTS HERE <span class="blink">▮</span></p><p class="dim">CREATE ONE OR JOIN WITH A CODE.</p><div class="empty-actions"><a class="btn btn-primary btn-sm" href="create.html">+ CREATE SHART</a><a class="btn btn-ghost btn-sm" href="shart.html">⌨ ENTER CODE</a></div></div>';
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
    '<a class="btn btn-primary btn-sm btn-block" href="shart.html?code='+escapeHTML(s.code)+'">OPEN SHART ➜</a>'+
  '</div>';
}

function copyCodeFromCard(btn){
  const code=btn.getAttribute("data-copy");
  navigator.clipboard.writeText(code).catch(function(){});
  toast('CODE '+'<b>'+code+'</b> COPIED!','ok');
}