<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"/>
<meta name="viewport" content="width=device-width, initial-scale=1.0"/>
<title>SHART — Login</title>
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
<body class="page-auth">
<div class="crt"></div>
<main class="auth-wrap">
  <div class="auth-card card">
    <a href="index.php" class="brand auth-brand">SHART_</a>
    <h1 class="auth-title">LOGIN</h1>
    <p class="auth-sub">WELCOME BACK, PLAYER.</p>
    <form id="loginForm" class="auth-form">
      <label class="field">
        <span class="field-label">USERNAME</span>
        <input id="username" class="field-input" placeholder="player01" autocomplete="username" required/>
      </label>
      <label class="field">
        <span class="field-label">PASSWORD</span>
        <input id="password" type="password" class="field-input" placeholder="••••••••" autocomplete="current-password" required/>
      </label>
      <p id="formError" class="form-error hidden"></p>
      <button type="submit" class="btn btn-primary btn-block btn-lg">ENTER ➜</button>
    </form>
    <button id="demoBtn" class="btn btn-ghost btn-block btn-sm">⚡ QUICKPLAY AS PLAYER01</button>
    <p class="auth-alt">NEW HERE? <a href="signup.php">SIGN UP →</a></p>
  </div>
</main>
<script src="js/app.js"></script>
<script src="js/auth.js"></script>
<script>
window.addEventListener("DOMContentLoaded",function(){
  var next=urlParam("next");
  if(next)document.querySelector(".auth-alt a").href="signup.php?next="+encodeURIComponent(next);
  if(ifAuthRedirect(nextUrl()))return;
  document.getElementById("loginForm").addEventListener("submit",function(e){
    e.preventDefault();
    doLogin(document.getElementById("username").value.trim(),document.getElementById("password").value);
  });
  document.getElementById("demoBtn").addEventListener("click",quickPlay);
});
</script>
</body>
</html>