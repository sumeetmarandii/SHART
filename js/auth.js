/* ============================================================
   SHART auth — signup, login, quick play, logout
   ============================================================ */
function ifAuthRedirect(page){
  if(isAuthed()){location.href=page;return true;}
  return false;
}
function nextUrl(){
  const n=urlParam("next");
  if(n){try{return decodeURIComponent(n);}catch(e){return n;}}
  return "dashboard.html";
}
function setSession(username){
  const tx=getTransactions();
  if(!tx.some(t=>t.type==="WELCOME_BONUS")){
    addTransaction("WELCOME_BONUS",LEDGER_LABELS.WELCOME_BONUS+" (+500)",500);
  }
  setCurrentUser({username:username,createdAt:Date.now()});
}
function showFormError(msg){
  const el=document.getElementById("formError");
  if(el){el.textContent=msg;el.classList.remove("hidden");}
}
function doLogin(username,password){
  const users=getUsers();
  const rec=users[username];
  if(!rec){showFormError("ACCOUNT NOT FOUND — SIGN UP FIRST.");return;}
  if(rec.password!==password){showFormError("WRONG PASSWORD, PAL. TRY AGAIN.");return;}
  setSession(username);
  location.href=nextUrl();
}
function doSignup(username,password,confirm){
  username=username.trim();
  if(username.length<3){showFormError("USERNAME MUST BE 3+ CHARACTERS.");return;}
  if(!/^[A-Za-z0-9_]+$/.test(username)){showFormError("USERNAME: LETTERS, NUMBERS, _ ONLY.");return;}
  if(password.length<4){showFormError("PASSWORD MUST BE 4+ CHARACTERS.");return;}
  if(password!==confirm){showFormError("PASSWORDS DON'T MATCH.");return;}
  const users=getUsers();
  if(users[username]){showFormError("USERNAME TAKEN — PICK ANOTHER.");return;}
  users[username]={username:username,password:password,createdAt:Date.now()};
  setUsers(users);
  setSession(username);
  location.href="dashboard.html";
}
function quickPlay(){
  const users=getUsers();const name="player01";
  if(!users[name]){
    users[name]={username:name,password:"demo123",createdAt:Date.now()};
    setUsers(users);
  }
  setSession(name);
  location.href="dashboard.html";
}
function doLogout(){
  localStorage.removeItem(LS.USER);
  toast("LOGGED OUT. SEE YOU, PLAYER. 👋","info");
  setTimeout(function(){location.href="index.html";},500);
}