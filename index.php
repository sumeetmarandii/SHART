<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"/>
<meta name="viewport" content="width=device-width, initial-scale=1.0"/>
<title>SHART — Make Your Prediction. Play With Friends.</title>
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
<body class="page-landing">
<div class="crt"></div>
<div class="scanline"></div>

<main class="landing">
  <p class="boot-text" id="bootText">&gt; _</p>
  <section class="landing-hero" id="hero">
    <h1 class="logo">SHART<span class="blink">_</span></h1>
    <p class="tagline">MAKE YOUR PREDICTION.<br/>PLAY WITH FRIENDS.</p>
    <div class="landing-cta">
      <a href="signup.php" class="btn btn-primary btn-lg">+ CREATE A SHART</a>
      <button id="joinCta" class="btn btn-secondary btn-lg" onclick="showJoinModal()">JOIN A SHART</button>
    </div>
    <p class="coin-notice"><span class="blink">🪙</span>&nbsp;VIRTUAL COINS ONLY — NO REAL MONEY · NO CASH VALUE</p>
    <div id="sessionArea" class="session-area"></div>
    <div class="landing-auth">
      <a href="login.php" class="btn btn-ghost btn-sm">LOGIN</a>
      <a href="signup.php" class="btn btn-ghost btn-sm">SIGN UP</a>
    </div>

    <section class="landing-matchups" id="landingMatchups">
      <div class="section-head landing-mx-head">
        <h2 class="section-title">🏆 TOURNAMENT BETS</h2>
        <span class="dim">ADMIN-SET · FIXED ODDS</span>
      </div>
      <div id="landingMatchupList" class="mx-list">
        <?php
        if (!function_exists('e')) {
            function e($v): string
            {
                return htmlspecialchars((string)($v ?? ''), ENT_QUOTES, 'UTF-8');
            }
        }
        if (!function_exists('coins')) {
            function coins($n): string
            {
                return number_format((int)$n);
            }
        }
        require 'db/db.php';
        $pdo = db();
        $stmt = $pdo->prepare(
            'SELECT m.id, m.code, m.title, m.category, m.note, m.status, m.stake_min, m.deadline, m.created_by, m.admin_only,
                    o0.label AS opt_0_label, o0.odds AS opt_0_odds,
                    o1.label AS opt_1_label, o1.odds AS opt_1_odds
             FROM matchups m
             LEFT JOIN matchup_options o0 ON o0.matchup_id = m.id AND o0.side = 0
             LEFT JOIN matchup_options o1 ON o1.matchup_id = m.id AND o1.side = 1
             WHERE m.admin_only = 0 AND m.status = "OPEN"
             ORDER BY m.created_at DESC'
        );
        $stmt->execute();
        $public = $stmt->fetchAll(PDO::FETCH_ASSOC);
        if (!empty($public)):
            foreach ($public as $m):
                $badge = ('OPEN' === $m['status']) ? 'badge badge-open' : 'badge badge-locked';
                $deadline = ($m['deadline']) ? '⏰ ' . date('M j, Y g:i A', strtotime($m['deadline'])) : '⏰ NO DEADLINE';
        ?>
        <div class="card mx-card" data-matchup="<?= (int) $m['id'] ?>">
          <div class="mx-head">
            <div class="mx-head-left"><span class="<?= $badge ?>">🟢 OPEN</span><span class="mx-cat"><?= e($m['category']) ?></span></div>
            <span class="mx-code"><?= e($m['code']) ?></span>
          </div>
          <h3 class="mx-title"><?= e($m['title']) ?></h3>
          <?php if ($m['note']): ?><p class="mx-note"><?= e($m['note']) ?></p><?php endif; ?>
          <p class="mx-deadline"><?= e($deadline) ?> · MIN STAKE 🪙 <?= coins($m['stake_min']) ?></p>
          <div class="mx-sides">
            <button type="button" class="mx-side" onclick="window.openMatchupBet(<?= (int) $m['id'] ?>, 0)">
              <span class="mx-side-label"><?= e($m['opt_0_label'] ?? 'Side 1') ?></span>
              <span class="mx-odds">×<?= e($m['opt_0_odds'] ?? '1.90') ?></span>
              <span class="mx-side-meta">👥 0</span>
            </button>
            <button type="button" class="mx-side" onclick="window.openMatchupBet(<?= (int) $m['id'] ?>, 1)">
              <span class="mx-side-label"><?= e($m['opt_1_label'] ?? 'Side 2') ?></span>
              <span class="mx-odds">×<?= e($m['opt_1_odds'] ?? '2.10') ?></span>
              <span class="mx-side-meta">👥 0</span>
            </button>
          </div>
        </div>
        <?php
            endforeach;
        else: ?>
        <div class="empty-state"><p>NO MATCHUPS YET <span class="blink">▮</span></p><p class="dim">THE ADMIN WILL POST TOURNAMENT BETS HERE.</p></div>
        <?php endif; ?>
      </div>
    </section>
  </section>
  <footer class="landing-footer">
    <marquee scrollamount="6">🪙 CREATE → INVITE → PREDICT → LOCK → RESULT → WIN → EARN → SHARE 🪙&nbsp;&nbsp;&nbsp;🪙 SOCIAL PREDICTION PLATFORM — VIRTUAL COINS ONLY 🪙</marquee>
  </footer>
</main>

<!-- JOIN MODAL -->
<div class="modal-backdrop hidden" id="joinModal">
  <div class="modal">
    <h2 class="modal-title">JOIN A SHART</h2>
    <p class="modal-sub">ENTER THE CODE FROM YOUR FRIEND.</p>
    <input id="joinCodeInput" class="field-input code-input" maxlength="6" placeholder="X7K92P" autocomplete="off"/>
    <p class="form-error hidden" id="joinError"></p>
    <div class="modal-actions">
      <button class="btn btn-secondary" onclick="closeJoinModal()">BACK</button>
      <button class="btn btn-primary" onclick="doJoin()">GO ➜</button>
    </div>
  </div>
</div>

<div id="toastRoot"></div>
<script src="js/app.js"></script>
<script src="js/auth.js"></script>
<script src="js/matchup.js"></script>
<script>
window.addEventListener("DOMContentLoaded",function(){
  renderSession();
  bootText();
  // Root-admin sharts are server-rendered above (visible to ALL users).
  // Then hydrate the JS cache from the public feed so betting works;
  // renderMatchupList() skips wiping server cards until the feed loads.
  if (typeof loadMatchups === "function") loadMatchups();
});
function bootText(){
  var el=document.getElementById("bootText");
  var msg="> SHART OS v0.1 ...... ONLINE.";
  var i=0;
  var t=setInterval(function(){
    i++;
    el.textContent=msg.slice(0,i);
    if(i>=msg.length){clearInterval(t);setTimeout(function(){document.body.classList.add("booted");},250);}
  },32);
}
function renderSession(){
  var area=document.getElementById("sessionArea");
  if(!isAuthed())return;
  var u=getCurrentUser();
  document.body.classList.add("authed");
  area.innerHTML='<a href="dashboard.php" class="btn btn-primary btn-sm">GO TO DASHBOARD ➜</a><p class="session-who">LOGGED IN AS '+escapeHTML(u.username.toUpperCase())+'</p>';
}
function showJoinModal(){
  document.getElementById("joinModal").classList.remove("hidden");
  document.getElementById("joinCodeInput").focus();
}
function closeJoinModal(){document.getElementById("joinModal").classList.add("hidden");}
async function doJoin(){
  var code=document.getElementById("joinCodeInput").value.trim().toUpperCase();
  var err=document.getElementById("joinError");
  if(!code){err.textContent="ENTER A CODE.";err.classList.remove("hidden");return;}
  if(!isAuthed()){location.href="login.php?next="+encodeURIComponent("shart.php?code="+code);return;}

  // 1) Fast path: local display cache.
  var sh=getSharts().find(function(s){return s.code===code;});

  // 2) Server fallback: a shart created by another user won't be in this
  //    browser's localStorage yet. The PHP backend (MySQL) is the source of
  //    truth, so check it before giving up.
  if(!sh){
    try{
      var r=await apiPost("api/sharts.php",{action:"get",code:code});
      if(r.body&&r.body.ok&&r.body.shart){
        sh=r.body.shart;
        // Warm the local cache so subsequent lookups are instant.
        try{
          var list=getSharts();
          if(!list.find(function(s){return s.code===sh.code;})){list.push(sh);saveSharts(list);}
        }catch(e){}
      }
    }catch(e){}
  }

  if(!sh){err.textContent="NO SHART FOUND WITH THAT CODE.";err.classList.remove("hidden");return;}
  err.classList.add("hidden");
  location.href="shart.php?code="+code;
}
</script>
</body>
</html>