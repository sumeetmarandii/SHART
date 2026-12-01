<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"/>
<meta name="viewport" content="width=device-width, initial-scale=1.0"/>
<title>SHART — Dashboard</title>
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
  <section class="dash-top card">
    <div>
      <h1 class="dash-greeting" id="greeting">GOOD EVENING!</h1>
      <p class="dash-sub">PLAYER: <span id="dashUser">—</span></p>
    </div>
    <div class="coin-pill-big"><span class="coin-emoji">🪙</span><span id="dashCoins">0</span><span class="coin-unit">&nbsp;SHART COINS</span></div>
  </section>

  <section class="dash-actions">
    <a href="create.php" class="btn btn-primary btn-lg">+ CREATE SHART</a>
    <!-- <button class="btn btn-secondary btn-lg" onclick="showJoinModal()" hidden>JOIN SHART</button> -->
    <a href="earn.php" class="btn btn-secondary btn-lg">🪙 EARN COINS</a>
  </section>

  <section class="card sharts-section" id="sharts">
    <div class="section-head">
      <h2 class="section-title">MY SHARTS</h2>
      <div class="tabs" id="shartTabs">
        <button data-tab="created" class="tab active">CREATED</button>
        <button data-tab="joined" class="tab">JOINED</button>
        <button data-tab="completed" class="tab">COMPLETED</button>
      </div>
    </div>
    <div id="shartList" class="shart-list"></div>
  </section>

  <section class="card matchups-section" id="matchups">
    <div class="section-head">
      <h2 class="section-title">🏆 TOURNAMENT BETS</h2>
      <div class="tabs" id="matchupTabs">
        <button data-mtab="open" class="tab active">OPEN</button>
        <button data-mtab="settled" class="tab">RESULTS</button>
      </div>
    </div>
    <p class="page-sub">ADMIN-SET MATCHUPS WITH FIXED ODDS. PICK A SIDE, STAKE YOUR COINS. 🪙</p>
    <div id="matchupList" class="mx-list">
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
</main>

<nav id="bottomnav"></nav>
<div id="toastRoot"></div>

<!-- JOIN MODAL -->
<div class="modal-backdrop hidden" id="joinModal">
  <div class="modal">
    <h2 class="modal-title">JOIN A SHART</h2>
    <p class="modal-sub">ENTER THE CODE FROM YOUR FRIEND.</p>
    <input id="joinCodeInput" class="field-input code-input" maxlength="6" placeholder="X7K92P" autocomplete="off"/>
    <p class="form-error hidden" id="joinError"></p>
    <div class="modal-actions">
      <button class="btn btn-secondary" onclick="closeJoinModal()">BACK</button>
      <button class="btn btn-primary" id="joinGoBtn" onclick="doJoinFromDashboard()">GO ➜</button>
    </div>
  </div>
</div>

<script src="js/app.js"></script>
<script src="js/matchup.js"></script>
<script src="js/dashboard.js"></script>
<script>
function showJoinModal(){
  var modal=document.getElementById("joinModal");
  modal.classList.remove("hidden");
  document.getElementById("joinCodeInput").value = "";
  document.getElementById("joinError").classList.add("hidden");
  document.getElementById("joinGoBtn").disabled = false;
  document.getElementById("joinGoBtn").textContent = "GO ➜";
  document.getElementById("joinCodeInput").focus();
}
function closeJoinModal(){
  document.getElementById("joinModal").classList.add("hidden");
}
// Close modal when clicking the backdrop (outside the modal card).
document.getElementById("joinModal").addEventListener("click",function(e){
  if(e.target === e.currentTarget){closeJoinModal();}
});
// Close modal on ESC key.
document.addEventListener("keydown",function(e){
  if(e.key === "Escape" && !document.getElementById("joinModal").classList.contains("hidden")){
    closeJoinModal();
  }
});
async function doJoinFromDashboard(){
  var btn=document.getElementById("joinGoBtn");
  var code=document.getElementById("joinCodeInput").value.trim().toUpperCase();
  var err=document.getElementById("joinError");
  if(!code){err.textContent="ENTER A CODE.";err.classList.remove("hidden");return;}
  err.classList.add("hidden");
  // Loading state: disable button so repeated clicks don't freeze/stack requests.
  btn.disabled = true;
  btn.textContent = "JOINING...";
  // 8s timeout so the UI never appears frozen if the server is slow/unreachable.
  var controller = new AbortController();
  var timeout = setTimeout(function(){controller.abort();}, 8000);
  try{
    var r=await apiPost("api/sharts.php",{action:"get",code:code},controller.signal);
    clearTimeout(timeout);
    if(r.body&&r.body.ok&&r.body.shart){
      closeJoinModal();
      // Show success toast before redirect
      toast('JOINED SHART! CODE: <b>'+code+'</b>','ok');
      // Redirect to shart room immediately
      location.href="shart.php?code="+code;
      return;
    }
    var msg = (r.body && r.body.error) || "NO SHART FOUND.";
    err.textContent = msg; err.classList.remove("hidden");
  }catch(e){
    err.textContent = e.name === 'AbortError' ? "REQUEST TIMED OUT — TRY AGAIN." : "SERVER UNREACHABLE — TRY AGAIN.";
    err.classList.remove("hidden");
  }finally{
    clearTimeout(timeout);
    btn.disabled = false;
    btn.textContent = "GO ➜";
  }
  // Fallback: check local cache if server lookup failed.
  try{
    var sh=getSharts().find(function(s){return s.code===code;});
    if(sh){
      closeJoinModal();
      toast('JOINED SHART! CODE: <b>'+code+'</b>','ok');
      // Redirect to shart room immediately
      location.href="shart.php?code="+code;
    }
  }catch(e){}
}
</script>
</body>
</html>