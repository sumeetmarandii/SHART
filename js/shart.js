/* ============================================================
   SHART room — join, predict, lock, result, settle, refund, share
   ============================================================ */
let current=null;
let selectedOption=null;
let roomUser=null;

window.addEventListener("DOMContentLoaded",function(){
  seedDemo();
  if(!guardAuth("sharts"))return;
  initRoom();
});

function initRoom(){
  roomUser=getCurrentUser();
  const code=(urlParam("code")||"").toUpperCase();
  if(!code){showMissing();return;}
  const sh=getSharts().find(function(s){return s.code===code;});
  if(!sh){showMissing();return;}
  current=sh;
  autoLockIfExpired();
  renderRoom();
}

function autoLockIfExpired(){
  if(current.deadline&&Date.now()>current.deadline&&(current.status==="OPEN"||current.status==="FULL")){
    current.status="LOCKED";
    saveSharts(getSharts());
    toast("DEADLINE REACHED — SHART AUTO-LOCKED. 🔒","info");
  }
}

/* ---------- helpers ---------- */
function isHost(){return roomUser&&current.host===roomUser.username;}
function currentPrediction(){
  if(!roomUser)return null;
  for(const opt in (current.predictions||{})){
    if(current.predictions[opt].includes(roomUser.username))return opt;
  }
  return null;
}
function joinable(){return current.status==="OPEN"||current.status==="FULL";}
function optionCount(opt){return (current.predictions||{})[opt]?current.predictions[opt].length:0;}
function onStateChange(msg){
  saveSharts(getSharts());
  refreshCoinPills();
  renderRoom();
  if(msg)toast(msg,"ok");
}

/* ---------- render ---------- */
function renderRoom(){
  const {players,pool}=shartStats(current);
  const ver=VERIFY_META[current.verification]||VERIFY_META.automatic;

  document.getElementById("roomBadge").innerHTML=badgeOf(current);
  document.getElementById("roomCodeChip").textContent=current.code+" 📋";
  document.getElementById("roomName").textContent=current.name;
  document.getElementById("roomQuestion").textContent=current.question;
  document.getElementById("roomLocation").textContent=current.location?("📍 "+current.location):"";
  document.getElementById("roomDeadline").textContent=current.deadline?("⏰ "+formatDate(current.deadline)):"⏰ NO DEADLINE";
  document.getElementById("statEntry").textContent=formatCoins(current.entryCoins);
  document.getElementById("statPlayers").textContent=players;
  document.getElementById("statMax").textContent=current.maxPlayers;
  document.getElementById("statPool").textContent=formatCoins(pool);
  document.getElementById("statVerify").textContent=ver.icon;
  document.getElementById("verifyLabel").textContent=ver.label;

  renderOptions();
  renderActions();
  renderResult();
}
function renderOptions(){
  const myPick=currentPrediction();
  const area=document.getElementById("optionArea");
  const isSettled=current.status==="SETTLED";
  const locked=current.status==="LOCKED"||isSettled||current.status==="CANCELLED";
  area.innerHTML=current.options.map(function(opt,i){
    const count=optionCount(opt);
    const sel=selectedOption===i;
    const mine=opt===myPick;
    const win=isSettled&&current.result===i;
    let cls="option-tile"+(sel?" selected":"")+(locked?" locked":"")+(mine?" picked":"")+(win?" winner":"");
    return '<button type="button" class="'+cls+'" onclick="selectOption('+i+')" '+(locked?"disabled":"")+'>'+
      '<span class="opt-label">'+escapeHTML(opt)+'</span>'+
      '<span class="opt-count">👥 '+count+'</span>'+
      (mine?'<span class="opt-you">▶ YOUR PICK</span>':'')+
      (win?'<span class="opt-win">🏆 WINNER</span>':'')+
    '</button>';
  }).join("");
}

function selectOption(i){
  if(!joinable())return;
  selectedOption=(selectedOption===i)?null:i;
  renderOptions();
  renderActions();
}

function renderActions(){
  const area=document.getElementById("actionArea");
  const myPick=currentPrediction();
  let html="";

  if(isHost()){
    if(current.status==="OPEN"||current.status==="FULL"){
      html='<div class="host-actions">'+
        '<button class="btn btn-accent btn-lg" onclick="lockShart()">🔒 LOCK SHART</button>'+
        '<button class="btn btn-danger" onclick="cancelShart()">🗑 CANCEL SHART</button>'+
        '<p class="host-note">YOU ARE THE HOST — LOCK THE SHART, THEN DECLARE THE RESULT.</p>'+
      '</div>';
    }else if(current.status==="LOCKED"){
      html='<div class="host-actions">'+
        '<button class="btn btn-primary btn-lg" onclick="declareResult()">🏆 DECLARE RESULT</button>'+
        '<button class="btn btn-danger" onclick="cancelShart()">🗑 CANCEL SHART</button>'+
        '<p class="host-note">SHART IS LOCKED. NO NEW PREDICTIONS. READY WHEN YOU ARE.</p>'+
      '</div>';
    }
  }else{
    if(current.status==="OPEN"||current.status==="FULL"){
      const bal=getBalance();
      const broke=bal<current.entryCoins;
      if(myPick){
        html+='<p class="pick-note">YOUR PICK IS SET: <b class="highlight">'+escapeHTML(myPick)+'</b></p>';
      }
      html+='<p class="pick-hint">'+(myPick?"SWITCH YOUR PICK — NO EXTRA COST.":"PICK AN OPTION TO JOIN.")+'</p>'+
        '<button class="btn btn-primary btn-lg btn-block" onclick="confirmJoin()"'+(selectedOption===null?" disabled":"")+'>'+
        (myPick?"UPDATE PICK":"JOIN THIS SHART")+' — 🪙 '+formatCoins(current.entryCoins)+'</button>'+
        (broke?'<p class="lock-note">NOT ENOUGH COINS. <a href="earn.html">EARN MORE 🪙</a></p>':'');
    }else if(current.status==="LOCKED"){
      html='<p class="lock-note">🔒 SHART IS LOCKED — PREDICTIONS FROZEN.'+
        (myPick?' YOUR PICK: <b>'+escapeHTML(myPick)+'</b>':' TOO LATE, PLAYER.')+'</p>';
    }
  }
  area.innerHTML=html;
}

function renderResult(){
  const area=document.getElementById("resultArea");
  if(current.status==="CANCELLED"){
    const wasIn=currentPrediction()!==null;
    area.innerHTML='<div class="result-panel result-cancelled">'+
      '<h3>🔴 SHART CANCELLED</h3>'+
      '<p>'+(wasIn?"YOUR ENTRY WAS REFUNDED.":"NO ENTRY — NOTHING LOST.")+'</p>'+
    '</div>';
    return;
  }
  if(current.status!=="SETTLED"){area.innerHTML="";return;}

  const {pool}=shartStats(current);
  const winOpt=current.options[current.result];
  const n=current.winners.length;
  const myPick=currentPrediction();
  const isWin=roomUser&&myPick===winOpt;
  const isPlayer=myPick!==null;

  let list=current.winners.map(function(nm){
    return '<li>'+escapeHTML(nm)+' — 🪙 '+formatCoins(current.payouts[nm])+'</li>';
  }).join("")||"<li class='dim'>NO WINNERS — ENTRIES REFUNDED</li>";

  const split=current.winners.map(function(nm){return formatCoins(current.payouts[nm]);}).join(" / ");
  const youWon=(isWin&&current.payouts[roomUser.username])?current.payouts[roomUser.username]:0;

  area.innerHTML='<div class="result-panel'+(isWin?" result-win":"")+'">'+
    '<h3>🏆 RESULT DECLARED</h3>'+
    '<p class="result-winner-opt">WINNING OPTION: <b>'+escapeHTML(winOpt)+'</b></p>'+
    '<div class="result-row"><span>POOL</span><b>🪙 '+formatCoins(pool)+'</b></div>'+
    '<div class="result-row"><span>WINNERS</span><b>'+n+'</b></div>'+
    (isWin?'<p class="win-amt">YOU WON +🪙 '+formatCoins(youWon)+' 🎉</p>':(isPlayer?'<p class="loss-amt">NO WIN THIS TIME. 😐</p>':''))+
    '<ul class="result-winners">'+list+'</ul>'+
    '<p class="result-note">🪙 '+formatCoins(pool)+' POOL → '+n+' WINNER'+(n===1?'':'S')+' → '+split+'</p>'+
  '</div>';
}
/* ---------- join / lock / settle / cancel ---------- */
async function confirmJoin(){
  if(selectedOption===null)return;
  const pick=current.options[selectedOption];
  const prev=currentPrediction();
  if(pick===prev){toast("THAT'S ALREADY YOUR PICK.","info");return;}

  const bal=getBalance();
  if(!prev&&bal<current.entryCoins){
    toast("NOT ENOUGH COINS — HEAD TO EARN.","err");
    return;
  }
  const confirmed=await openModal({
    title:prev?"UPDATE YOUR PICK?":"JOIN THIS SHART?",
    bodyHtml:'<p>'+escapeHTML(current.name)+'</p>'+
      '<p>OPTION: <b class="highlight">'+escapeHTML(pick)+'</b></p>'+
      (prev?'<p>FROM: <span class="dim">'+escapeHTML(prev)+'</span> — NO EXTRA COST.</p>':'<p>ENTRY: <b>🪙 '+formatCoins(current.entryCoins)+'</b></p><p>YOUR BALANCE: 🪙 '+formatCoins(bal)+'</p>'),
    actions:[{label:prev?"YES, SWAP":"JOIN NOW",value:"ok",primary:true}]
  });
  if(confirmed!=="ok")return;

  if(prev&&prev!==pick){
    current.predictions[prev]=current.predictions[prev].filter(function(n){return n!==roomUser.username;});
  }else if(!prev){
    addTransaction("SHART_ENTRY",LEDGER_LABELS.SHART_ENTRY+" ("+current.code+")",-current.entryCoins);
  }
  if(!current.predictions[pick])current.predictions[pick]=[];
  if(prev!==pick){
    current.predictions[pick].push(roomUser.username);
    selectedOption=null;
  }
  const {players}=shartStats(current);
  if(players>=current.maxPlayers)current.status="FULL";
  onStateChange(prev?"PICK UPDATED!":"JOINED "+current.code+"! 🪙 -"+formatCoins(current.entryCoins));
}

async function lockShart(){
  if(current.status==="LOCKED")return;
  const confirmed=await openModal({
    title:"LOCK THIS SHART? 🔒",
    bodyHtml:"<p>ONCE LOCKED, NO ONE CAN JOIN OR CHANGE PREDICTIONS.</p><p>TILL THE RESULT, LOCK IS FINAL.</p>",
    actions:[{label:"LOCK IT",value:"ok",primary:true}]
  });
  if(confirmed!=="ok")return;
  current.status="LOCKED";
  onStateChange("SHART LOCKED! 🔒 PREDICTIONS FROZEN.");
}

async function cancelShart(){
  const confirmed=await openModal({
    title:"CANCEL THIS SHART? 🗑",
    bodyHtml:"<p>ALL ENTRIES WILL BE REFUNDED TO PLAYERS.</p><p>THIS CANNOT BE UNDONE.</p>",
    actions:[{label:"CANCEL SHART",value:"ok",danger:true}]
  });
  if(confirmed!=="ok")return;
  const wasIn=currentPrediction()!==null;
  if(wasIn){
    addTransaction("SHART_REFUND",LEDGER_LABELS.SHART_REFUND+" ("+current.code+")",current.entryCoins);
  }
  current.status="CANCELLED";
  current.settledAt=Date.now();
  onStateChange("SHART CANCELLED"+(wasIn?" — ENTRY REFUNDED 🪙":""));
}

async function declareResult(){
  const opts=current.options.map(function(o,i){
    return '<label class="radio-line"><input type="radio" name="winner" value="'+i+'" '+(i===0?"checked":"")+'/><span>'+escapeHTML(o)+'</span></label>';
  }).join("");
  const ans=await openModal({
    title:"DECLARE THE WINNER 🏆",
    bodyHtml:'<div class="radio-stack">'+opts+'</div>',
    actions:[{label:"DECLARE RESULT",value:"ok",primary:true}]
  });
  if(ans!=="ok")return;
  const picked=document.querySelector(".modal input[name=winner]:checked");
  const idx=picked?parseInt(picked.value,10):0;
  settleShart(idx);
}

function settleShart(winIdx){
  const winOpt=current.options[winIdx];
  const winners=(current.predictions[winOpt]||[]).slice();
  const {pool}=shartStats(current);
  const n=winners.length;
  const payouts={};
  let per=0,rem=0;
  if(n>0){
    per=Math.floor(pool/n);
    rem=pool-(per*n);
  }
  winners.forEach(function(name,i){payouts[name]=per+(i<rem?1:0);});

  current.result=winIdx;
  current.winners=winners;
  current.payouts=payouts;
  current.status="SETTLED";
  current.settledAt=Date.now();

  const you=roomUser?roomUser.username:null;
  if(you){
    if(n>0&&winners.includes(you)){
      addTransaction("SHART_WIN",LEDGER_LABELS.SHART_WIN+" ("+current.code+")",payouts[you]);
    }else if(n===0&&currentPrediction()){
      addTransaction("SHART_REFUND",LEDGER_LABELS.SHART_REFUND+" ("+current.code+")",current.entryCoins);
    }
  }
  onStateChange(n>0?"RESULT DECLARED — PAYOUTS SENT 🏆":"NO WINNERS — ALL ENTRIES REFUNDED");
}

/* ---------- share / copy ---------- */
function shareRoom(){
  shareShart(current.code,current.name+" — "+current.question);
}
function copyCode(){
  navigator.clipboard.writeText(current.code).catch(function(){});
  toast('SHART CODE <b>'+current.code+'</b> COPIED!','ok');
}
function showMissing(){
  document.getElementById("roomMain").classList.add("hidden");
  document.getElementById("roomMissing").classList.remove("hidden");
}
function findByCode(){
  const code=document.getElementById("roomCodeFind").value.trim().toUpperCase();
  const err=document.getElementById("roomFindError");
  if(!code){err.textContent="ENTER A CODE.";err.classList.remove("hidden");return;}
  const sh=getSharts().find(function(s){return s.code===code;});
  if(!sh){err.textContent="NO SHART FOUND WITH THAT CODE.";err.classList.remove("hidden");return;}
  location.href="shart.html?code="+code;
}