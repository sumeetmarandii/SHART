<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"/>
<meta name="viewport" content="width=device-width, initial-scale=1.0"/>
<title>SHART — Create a Shart</title>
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

<main class="page page-create">
  <section class="card">
    <h1 class="page-title">CREATE SHART</h1>
    <p class="page-sub">SET UP YOUR PREDICTION GAME. YOU ARE THE HOST.</p>
    <form id="createForm" class="create-form" novalidate>
      <label class="field">
        <span class="field-label">SHART NAME</span>
        <input id="name" class="field-input" maxlength="40" placeholder="India vs Australia" required/>
      </label>
      <label class="field">
        <span class="field-label">QUESTION</span>
        <input id="question" class="field-input" maxlength="80" placeholder="Who will win?" required/>
      </label>
      <div class="field">
        <span class="field-label">OPTIONS (2 – 5)</span>
        <div id="optionRows"></div>
        <button type="button" class="btn btn-ghost btn-sm" onclick="addOptionRow()">+ ADD OPTION</button>
      </div>
      <div class="grid-2">
        <label class="field">
          <span class="field-label">ENTRY COINS</span>
          <input id="entry" type="number" class="field-input" min="25" step="25" value="100" required/>
        </label>
        <label class="field">
          <span class="field-label">MAX PLAYERS</span>
          <input id="maxPlayers" type="number" class="field-input" min="2" max="999999" value="10" required/>
        </label>
      </div>
      <label class="field">
        <span class="field-label">DEADLINE (OPTIONAL)</span>
        <input id="deadline" type="datetime-local" class="field-input"/>
      </label>
      <label class="field">
        <span class="field-label">LOCATION (OPTIONAL)</span>
        <input id="location" class="field-input" maxlength="60" placeholder="Sydney Cricket Ground"/>
      </label>
      <div class="field">
        <span class="field-label">VERIFICATION METHOD</span>
        <label class="radio-line"><input type="radio" name="verification" value="automatic" checked/><span>🟢 AUTOMATIC</span></label>
        <label class="radio-line"><input type="radio" name="verification" value="host"/><span>👑 HOST DECIDES</span></label>
        <label class="radio-line"><input type="radio" name="verification" value="community"/><span>👥 COMMUNITY CONSENSUS</span></label>
        <label class="radio-line"><input type="radio" name="verification" value="evidence"/><span>📄 EVIDENCE</span></label>
        <label class="radio-line"><input type="radio" name="verification" value="multiple"/><span>🔀 MULTIPLE VERIFICATION</span></label>
      </div>
      <p id="formError" class="form-error hidden"></p>
      <button type="submit" class="btn btn-primary btn-block btn-lg">LAUNCH SHART ➜</button>
    </form>
  </section>
</main>

<nav id="bottomnav"></nav>
<div id="toastRoot"></div>
<script src="js/app.js"></script>
<script src="js/create.js"></script>
</body>
</html>