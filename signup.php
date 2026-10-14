<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"/>
<meta name="viewport" content="width=device-width, initial-scale=1.0"/>
<title>SHART — Sign Up</title>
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
    <h1 class="auth-title">SIGN UP</h1>
    <p class="auth-sub">CLAIM YOUR <span class="highlight">+500 SHART COINS 🪙</span></p>
    <form id="signupForm" class="auth-form">
      <label class="field">
        <span class="field-label">USERNAME</span>
        <input id="username" class="field-input" placeholder="player01" autocomplete="username" required/>
      </label>
      <label class="field">
        <span class="field-label">PASSWORD</span>
        <input id="password" type="password" class="field-input" placeholder="••••••••" autocomplete="new-password" required/>
        <small class="field-hint">4+ CHARACTERS. NO OTP, NO EMAIL, NO PHONE.</small>
      </label>
      <label class="field">
        <span class="field-label">CONFIRM PASSWORD</span>
        <input id="confirm" type="password" class="field-input" placeholder="••••••••" autocomplete="new-password" required/>
      </label>
      <p id="formError" class="form-error hidden"></p>
      <button type="submit" class="btn btn-primary btn-block btn-lg">CLAIM +500 🪙 ➜</button>
    </form>
    <p class="auth-alt">ALREADY PLAYING? <a href="login.php">LOGIN →</a></p>
  </div>
</main>
<script src="js/app.js"></script>
<script src="js/auth.js"></script>
<script>
window.addEventListener("DOMContentLoaded",function(){
  if(ifAuthRedirect("dashboard.php"))return;
  document.getElementById("signupForm").addEventListener("submit",function(e){
    e.preventDefault();
    doSignup(
      document.getElementById("username").value,
      document.getElementById("password").value,
      document.getElementById("confirm").value
    );
  });
});
</script>
</body>
</html>