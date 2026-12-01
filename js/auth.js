/* ============================================================
   SHART auth — server sessions rule (api/auth.php), local is cache
   ============================================================ */
function ifAuthRedirect(page){
  if(isAuthed()){location.href=page;return true;}
  return false;
}
function nextUrl(){
  const n=urlParam("next");
  if(n){
    try{
      const target=new URL(n,location.origin);
      if(target.origin===location.origin)return target.pathname.replace(/^\/+/,"")+target.search+target.hash;
    }catch(e){}
  }
  return "dashboard.php";
}
async function setSession(username){
  // Server is truth: refresh balance + sharts right after login.
  try { await syncWalletFromServer(); } catch (e) {}
  try { await syncShartsFromServer(); } catch (e) {}
  const users=getUsers();
  const rec=users[username]||{};
  setCurrentUser({username:username,role:rec.role||"user",createdAt:Date.now()});
}
function showFormError(msg){
  const el=document.getElementById("formError");
  if(el){el.textContent=msg;el.classList.remove("hidden");}
}
async function doLogin(username,password){
  username=(username||"").trim();
  if(!username||!password){showFormError("ENTER USERNAME AND PASSWORD.");return;}
  showFormError(""); // clear
  try{
    const r=await apiPost("api/auth.php",{action:"login",username:username,password:password});
    if(!r.body || !r.body.ok){showFormError((r.body&&r.body.error)||"LOGIN FAILED.");return;}
    const users=getUsers();
    users[username]={username:username,createdAt:Date.now()};
    setUsers(users);
    setCurrentUser({username:username,role:(r.body.user&&r.body.user.role)||"user",createdAt:Date.now()});
    if(typeof r.body.balance==="number")setCachedBalance(r.body.balance);
    if(typeof r.body.csrf==="string")setCsrfToken(r.body.csrf);
    try{await syncWalletFromServer();}catch(e){}
    try{await syncShartsFromServer();}catch(e){}
    location.href=nextUrl();
  }catch(e){showFormError("SERVER UNREACHABLE — TRY AGAIN.");}
}
async function doSignup(username,password,confirm){
  username=(username||"").trim();
  if(username.length<3){showFormError("USERNAME MUST BE 3+ CHARACTERS.");return;}
  if(!/^[A-Za-z0-9_]+$/.test(username)){showFormError("USERNAME: LETTERS, NUMBERS, _ ONLY.");return;}
  if(password.length<4){showFormError("PASSWORD MUST BE 4+ CHARACTERS.");return;}
  if(password!==confirm){showFormError("PASSWORDS DON'T MATCH.");return;}
  try{
    const r=await apiPost("api/auth.php",{action:"signup",username:username,password:password});
    if(!r.body || !r.body.ok){showFormError((r.body&&r.body.error)||"SIGNUP FAILED.");return;}
    const users=getUsers();
    users[username]={username:username,createdAt:Date.now()};
    setUsers(users);
    setCurrentUser({username:username,role:"user",createdAt:Date.now()});
    if(typeof r.body.balance==="number")setCachedBalance(r.body.balance);
    if(typeof r.body.csrf==="string")setCsrfToken(r.body.csrf);
    try{await syncWalletFromServer();}catch(e){}
    try{await syncShartsFromServer();}catch(e){}
    location.href=nextUrl();
  }catch(e){showFormError("SERVER UNREACHABLE — TRY AGAIN.");}
}
async function quickPlay(){
  // Demo account lives in the DB seed (player01 / demo123).
  await doLogin("player01","demo123");
}
async function doLogout(){
  try{await apiPost("api/auth.php",{action:"logout"});}catch(e){}
  localStorage.removeItem(LS.USER);
  localStorage.removeItem(LS.CSRF);
  toast("LOGGED OUT. SEE YOU, PLAYER. 👋","info");
  setTimeout(function(){location.href="index.php";},500);
}