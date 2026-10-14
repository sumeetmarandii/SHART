<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"/>
<meta name="viewport" content="width=device-width, initial-scale=1.0"/>
<title>SHART — Profile</title>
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
  <section class="card profile-head">
    <div class="profile-avatar">👾</div>
    <div class="profile-info">
      <p class="section-title">PLAYER</p>
      <h1 class="profile-name" id="profileUser">—</h1>
      <p class="profile-coins">BALANCE: 🪙 <span id="profileCoins">0</span> SHART COINS</p>
    </div>
    <button class="btn btn-danger" onclick="doLogout()">LOG OUT ⏻</button>
  </section>

  <section class="card">
    <div class="section-head"><h2 class="section-title">TRANSACTION HISTORY</h2></div>
    <div class="table-wrap">
      <table class="table">
        <thead><tr><th>TYPE</th><th>LABEL</th><th>AMOUNT</th><th>DATE</th></tr></thead>
        <tbody id="txBody"></tbody>
      </table>
    </div>
  </section>
</main>

<nav id="bottomnav"></nav>
<div id="toastRoot"></div>
<script src="js/app.js"></script>
<script src="js/auth.js"></script>
<script>
window.addEventListener("DOMContentLoaded",function(){
  if(!guardAuth("profile"))return;
  renderProfile();
});
function renderProfile(){
  var u=getCurrentUser();
  document.getElementById("profileUser").textContent=u.username.toUpperCase();
  document.getElementById("profileCoins").textContent=formatCoins(getBalance());
  var txs=getTransactions();
  var body=document.getElementById("txBody");
  if(!txs.length){
    body.innerHTML='<tr><td colspan="4" class="dim table-empty">NO TRANSACTIONS YET — GO EARN SOME COINS! 🪙</td></tr>';
    return;
  }
  body.innerHTML=txs.map(function(t){
    var pos=(t.amount>=0);
    return '<tr>'+
      '<td><span class="tx-type">'+escapeHTML(t.type)+'</span></td>'+
      '<td>'+escapeHTML(t.label)+'</td>'+
      '<td class="'+(pos?"amount-pos":"amount-neg")+'">'+(pos?"+":"−")+formatCoins(Math.abs(t.amount))+' 🪙</td>'+
      '<td class="dim">'+formatDate(t.ts)+'</td>'+
    '</tr>';
  }).join("");
}
</script>
</body>
</html>