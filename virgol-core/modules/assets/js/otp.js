/* VIRGOL OTP runtime (module-driven; REST endpoints). */
(function(){'use strict';
var cfg=window.VirgolOtp||{};
function q(sel){return document.querySelector(sel);}
function boot(){var root=q('[data-virgol-otp]');if(!root)return;
var mobile=q('[data-virgol-otp-mobile]'),send=q('[data-virgol-otp-send]'),verifyRow=q('.virgol-otp__verify'),verify=q('[data-virgol-otp-verify]'),code=q('[data-virgol-otp-code]'),msg=q('[data-virgol-otp-message]');
function say(text,error){msg.textContent=text;msg.classList.toggle('virgol-otp__message--error',!!error);}
send.addEventListener('click',function(){
if(mobile.value.trim().length<10){say('شماره موبایل را کامل وارد کنید',true);return;}
send.disabled=true;say('در حال ارسال...');
fetch(cfg.restRoot+'/otp/request',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({mobile:mobile.value.trim()})})
.then(function(r){return r.json().then(function(d){return{ok:r.ok,d:d};});})
.then(function(res){send.disabled=false;
if(res.ok){verifyRow.hidden=false;code.focus();say(cfg.i18n&&cfg.i18n.sent||'کد ارسال شد');}
else{say((res.d&&res.d.message)||'خطا',true);}})
.catch(function(){send.disabled=false;say(cfg.i18n&&cfg.i18n.error||'خطا',true);});
});
verify.addEventListener('click',function(){
if(code.value.trim().length<4){say('کد را کامل وارد کنید',true);return;}
verify.disabled=true;
fetch(cfg.restRoot+'/otp/verify',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({mobile:mobile.value.trim(),code:code.value.trim()})})
.then(function(r){return r.json().then(function(d){return{ok:r.ok,d:d};});})
.then(function(res){verify.disabled=false;
if(res.ok&&res.d.redirect){window.location.href=res.d.redirect;return;}
say((res.d&&res.d.message)||'خطا',true);})
.catch(function(){verify.disabled=false;say('خطا',true);});
});
}
if(document.readyState==='loading'){document.addEventListener('DOMContentLoaded',boot);}else{boot();}
})();
