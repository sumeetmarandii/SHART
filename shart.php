<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"/>
<meta name="viewport" content="width=device-width, initial-scale=1.0"/>
<title>SHART — Room</title>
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
<body class="page-app page-room">
<div class="crt"></div>
<header id="topnav"></header>

<main class="page">
  <section id="roomMain" class="card room-card">
    <div class="room-head">
      <div class="room-head-left">
        <span id="roomBadge" class="badge">🟢 OPEN</span>
        <span class="room-code">CODE:
          <button id="roomCodeChip" class="copy-chip" onclick="copyCode()">X7K92P 📋</button>
        </span>
      </div>
      <span id="roomDeadline" class="room-deadline">⏰ —</span>
    </div>

    <h1 class="room-name" id="roomName">—</h1>
    <p class="room-question" id="roomQuestion">—</p>
    <p class="room-location" id="roomLocation"></p>

    <div class="room-stats">
      <div class="stat"><span class="stat-num">🪙 <span id="statEntry">—</span></span><span class="stat-label">ENTRY</span></div>
      <div class="stat"><span class="stat-num"><span id="statPlayers">0</span>/<span id="statMax">0</span></span><span class="stat-label">PLAYERS</span></div>
      <div class="stat"><span class="stat-num">🪙 <span id="statPool">0</span></span><span class="stat-label">POOL</span></div>
      <div class="stat"><span class="stat-num" id="statVerify">🟢</span><span class="stat-label">VERIFY</span></div>
    </div>
    <p class="verification-line">VERIFICATION: <span id="verifyLabel" class="highlight">AUTOMATIC</span></p>

    <div id="optionArea" class="option-area"></div>
    <div id="actionArea" class="action-area"></div>
    <div id="resultArea"></div>

    <div class="room-actions">
      <button class="btn btn-secondary btn-block btn-lg" onclick="shareRoom()">📤 SHARE SHART</button>
    </div>
  </section>

  <section id="roomMissing" class="card hidden">
    <h1 class="page-title">NOT FOUND</h1>
    <p class="page-sub">ENTER A CODE TO FIND YOUR SHART.</p>
    <input id="roomCodeFind" class="field-input code-input" maxlength="6" placeholder="X7K92P"/>
    <p class="form-error hidden" id="roomFindError"></p>
    <button class="btn btn-primary btn-block btn-lg" onclick="findByCode()">SEARCH ➜</button>
  </section>
</main>

<nav id="bottomnav"></nav>
<div id="toastRoot"></div>
<script src="js/app.js"></script>
<script src="js/shart.js"></script>
</body>
</html>