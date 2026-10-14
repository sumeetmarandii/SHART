/* ============================================================
   SHART create — validate, generate code, save, launch room
   ============================================================ */
window.addEventListener("DOMContentLoaded",function(){
  if(!guardAuth("create"))return;
  initCreateForm();
});

function initCreateForm(){
  const rows=document.getElementById("optionRows");
  rows.innerHTML="";
  addOptionRow();
  addOptionRow();
  document.getElementById("createForm").addEventListener("submit",function(e){
    e.preventDefault();
    submitCreate();
  });
}

function addOptionRow(){
  const rows=document.getElementById("optionRows");
  if(rows.querySelectorAll(".option-row").length>=5){toast("MAX 5 OPTIONS, HOST.","err");return;}
  const n=rows.querySelectorAll(".option-row").length+1;
  const row=document.createElement("div");
  row.className="option-row";
  row.innerHTML='<input class="field-input option-input" maxlength="28" placeholder="OPTION '+n+'..." />'+
    '<button type="button" class="icon-btn" onclick="removeOptionRow(this)" title="remove option">×</button>';
  rows.appendChild(row);
}
function removeOptionRow(btn){
  const rows=document.querySelectorAll(".option-row");
  if(rows.length<=2){toast("HOST NEEDS AT LEAST 2 OPTIONS.","err");return;}
  btn.parentElement.remove();
}
function collectOptions(){
  return Array.from(document.querySelectorAll(".option-input")).map(function(i){return i.value.trim();}).filter(Boolean);
}
function showErr(msg){const el=document.getElementById("formError");if(el){el.textContent=msg;el.classList.remove("hidden");}}

async function submitCreate(){
  const name=document.getElementById("name").value.trim();
  const question=document.getElementById("question").value.trim();
  const options=collectOptions();
  const entry=parseInt(document.getElementById("entry").value,10);
  const maxPlayers=parseInt(document.getElementById("maxPlayers").value,10);
  const deadlineVal=document.getElementById("deadline").value;
  const location=document.getElementById("location").value.trim();
  const verEl=document.querySelector('input[name="verification"]:checked');
  const verification=verEl?verEl.value:"automatic";

  if(name.length<3){showErr("SHART NAME NEEDS 3+ CHARACTERS.");return;}
  if(question.length<3){showErr("ASK A REAL QUESTION.");return;}
  if(options.length<2){showErr("ADD AT LEAST 2 OPTIONS.");return;}
  if(new Set(options).size!==options.length){showErr("OPTIONS MUST BE UNIQUE.");return;}
  if(!(entry>=25)){showErr("ENTRY MUST BE AT LEAST 25 SHART COINS.");return;}
  if(!(maxPlayers>=2)){showErr("MAX PLAYERS MUST BE AT LEAST 2.");return;}
  if(deadlineVal){
    const dl=new Date(deadlineVal).getTime();
    if(dl<=Date.now()){showErr("DEADLINE MUST BE IN THE FUTURE.");return;}
  }

  // Server is source of truth: create in MySQL so it shows in the
  // DB + admin panel + every device. Local cache is only display.
  showErr("");
  const btn=document.querySelector('#createForm button[type="submit"]');
  if(btn){btn.disabled=true;btn.textContent="LAUNCHING...";}
  try{
    const r=await apiPost("api/sharts.php",{
      action:"create",name:name,question:question,options:options,
      entryCoins:entry,maxPlayers:maxPlayers,
      deadline:deadlineVal?new Date(deadlineVal).getTime():null,
      location:location||null,verification:verification
    });
    if(!r.body||!r.body.ok){
      showErr((r.body&&r.body.error)||"CREATE FAILED.");
      if(btn){btn.disabled=false;btn.textContent="LAUNCH SHART ➜";}
      if(r.status===401){setTimeout(function(){location.href="login.php?next="+encodeURIComponent("create.php");},800);}
      return;
    }
    const sh=r.body.shart;
    if(typeof r.body.balance==="number")setCachedBalance(r.body.balance);
    try{await syncWalletFromServer();}catch(e){}
    try{await syncShartsFromServer();}catch(e){}
    const errEl=document.getElementById("formError");
    if(errEl)errEl.classList.add("hidden");
    toast('SHART LAUNCHED! CODE: <b>'+sh.code+'</b>','ok');
    setTimeout(function(){location.href="shart.php?code="+sh.code;},650);
  }catch(e){
    showErr("SERVER UNREACHABLE — TRY AGAIN.");
    if(btn){btn.disabled=false;btn.textContent="LAUNCH SHART ➜";}
  }
}