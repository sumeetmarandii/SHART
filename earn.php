<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"/>
<meta name="viewport" content="width=device-width, initial-scale=1.0"/>
<title>SHART — Earn Coins</title>
<link rel="preconnect" href="https://fonts.googleapis.com"/>
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin/>
<link href="https://fonts.googleapis.com/css2?family=Press+Start+2P&family=VT323&display=swap" rel="stylesheet"/>
<link rel="stylesheet" href="css/style.css"/>
<link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='90'>🪙</text></svg>"/>
<meta name="theme-color" content="#101010"/>
<script>
(function(){try{var p=localStorage.getItem("shart_theme")||"system";var d=p==="system"?(window.matchMedia&&matchMedia("(prefers-color-scheme: light)").matches?"light":"dark"):p;document.documentElement.setAttribute("data-theme",d);document.documentElement.setAttribute("data-theme-pref",p);}catch(e){document.documentElement.setAttribute("data-theme","dark");}})();
</script>
</head>
<body class="page-app">
<div class="crt"></div>
<header id="topnav"></header>

<main class="page">
  <h1 class="page-title">EARN COINS</h1>
  <p class="page-sub">FILL YOUR POCKETS, PLAYER. 🪙</p>

  <section class="earn-grid">
    <div class="card earn-card">
      <div class="earn-icon">📤</div>
      <h3 class="earn-title">SHARE A SHART</h3>
      <p class="earn-desc">SHARE YOUR SHART LINK AND SPREAD THE FUN.</p>
      <p class="earn-reward">+50 🪙 PER SHARE</p>
      <button class="btn btn-primary btn-block" onclick="shareEarn()">SHARE NOW</button>
    </div>
    <div class="card earn-card">
      <div class="earn-icon">🤝</div>
      <h3 class="earn-title">INVITE A FRIEND</h3>
      <p class="earn-desc">SEND A FRIEND TO SHART AND REAP THE REWARD.</p>
      <p class="earn-reward">+250 🪙 PER DAY</p>
      <button class="btn btn-secondary btn-block" id="inviteBtn" onclick="inviteFriend()">INVITE NOW</button>
    </div>
    <div class="card earn-card">
      <div class="earn-icon">🎁</div>
      <h3 class="earn-title">DAILY BONUS</h3>
      <p class="earn-desc">CHECK IN EVERY DAY. FREE COINS, EASY.</p>
      <p class="earn-reward">+25 🪙 PER DAY</p>
      <button class="btn btn-primary btn-block" id="dailyBtn" onclick="claimDaily()">CLAIM BONUS</button>
    </div>
  </section>

  <section class="card balance-card">
    <p class="section-title">YOUR BALANCE</p>
    <p class="balance-big">🪙 <span id="earnBalance">0</span> SHART COINS</p>
  </section>
</main>

<nav id="bottomnav"></nav>
<div id="toastRoot"></div>
<script src="js/app.js"></script>
<script src="js/auth.js"></script>
<script>
window.addEventListener("DOMContentLoaded",function(){
  if(!guardAuth("earn"))return;
  renderEarn();
});
async function renderEarn(){
  var cached=(typeof getCachedBalance==="function")?getCachedBalance():null;
  document.getElementById("earnBalance").textContent=formatCoins(cached!==null?cached:getBalance());
  try{
    const r=await apiPost("api/wallet.php",{action:"balance"});
    if(r.body&&r.body.ok){
      if(typeof r.body.balance==="number"){
        setCachedBalance(r.body.balance);
        document.getElementById("earnBalance").textContent=formatCoins(r.body.balance);
      }
      // Derive claimed-today state from the server ledger, not local cache.
      var today=new Date().toISOString().slice(0,10);
      (r.body.transactions||[]).forEach(function(t){
        var day=String(t.created_at||"").slice(0,10);
        if(day!==today)return;
        if(t.type==="DAILY_BONUS"){
          var b=document.getElementById("dailyBtn");b.disabled=true;b.textContent="CLAIMED TODAY \u2713";
        }
        if(t.type==="REFERRAL_REWARD"){
          var i=document.getElementById("inviteBtn");i.disabled=true;i.textContent="INVITED TODAY \u2713";
        }
      });
    }
  }catch(e){}
}
async function claimDaily(){
  try{
    const r=await apiPost("api/wallet.php",{action:"daily"});
    if(!r.body||!r.body.ok){toast(escapeHTML((r.body&&r.body.error)||"CLAIM FAILED."),"info");return;}
    if(typeof r.body.balance==="number")setCachedBalance(r.body.balance);
    addTransaction("DAILY_BONUS","Daily Bonus (+25)",25);
    try{await syncWalletFromServer();}catch(e){}
    refreshCoinPills();
    var b=document.getElementById("dailyBtn");b.disabled=true;b.textContent="CLAIMED TODAY \u2713";
    document.getElementById("earnBalance").textContent=formatCoins(r.body.balance);
    toast("<b>+25 🪙</b> DAILY BONUS CREDITED!","ok");
  }catch(e){toast("SERVER UNREACHABLE - TRY AGAIN.","err");}
}
async function inviteFriend(){
  var link=location.origin+location.pathname.replace(/[^/]*$/,"")+"index.php";
  var text="HEY! JOIN ME ON SHART - FAST, FREE, FUN PREDICTIONS. "+link;
  if(navigator.share){navigator.share({title:"SHART INVITE",text:text}).catch(function(){});}
  else{navigator.clipboard.writeText(text).catch(function(){});toast("INVITE LINK COPIED TO CLIPBOARD!","info");}
  try{
    const r=await apiPost("api/wallet.php",{action:"invite"});
    if(!r.body||!r.body.ok){toast(escapeHTML((r.body&&r.body.error)||"EARN FAILED."),"info");return;}
    if(typeof r.body.balance==="number")setCachedBalance(r.body.balance);
    addTransaction("REFERRAL_REWARD","Referral Reward (+250)",250);
    try{await syncWalletFromServer();}catch(e){}
    refreshCoinPills();
    var i=document.getElementById("inviteBtn");i.disabled=true;i.textContent="INVITED TODAY \u2713";
    document.getElementById("earnBalance").textContent=formatCoins(r.body.balance);
    toast("<b>+250 🪙</b> REFERRAL REWARD CREDITED!","ok");
  }catch(e){toast("SERVER UNREACHABLE - TRY AGAIN.","err");}
}
function shareEarn(){
  const picks=getSharts();
  if(!picks.length){toast("CREATE A SHART FIRST - NOTHING TO SHARE YET.","err");return;}
  shareShart(picks[0].code,picks[0].name+" - "+picks[0].question);
}
</script>
</body>
</html>