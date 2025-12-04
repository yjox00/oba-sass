(function () {
  const $  = (s, c=document)=>c.querySelector(s);
  const $$ = (s, c=document)=>Array.from(c.querySelectorAll(s));

  const wrap = document.getElementById('account-page');
  if (!wrap) return;

  const CFG   = window.ACCOUNT_CFG || {};
  const AJAX  = (CFG.ajax && CFG.ajax.url) ? CFG.ajax.url : (window.ajaxurl || '/wp-admin/admin-ajax.php');
  const NONCE = CFG.nonce || '';
  const T     = (k, fb) => (CFG.strings && CFG.strings[k]) || fb;

  const el = {
    email: $('#account-email'),
    send:  $('#btn-send'),
    useOtpBtn: $('#account-use-otp'),
    otpRow: $('#otp-row'),
    otp: $('#account-otp'),
    otpVerify: $('#otp-verify'),
    otpResend: $('#otp-resend'),
    feedback: $('#account-login-feedback'),
    loginCard: $('#account-login'),
    dashCard: $('#account-dashboard'),
    userEmail: $('#account-user-email'),
    tabs: $$('.account-tabs .tab'),
    tabPanels: $$('.tab-panel'),
    trialsList: $('#trials-list'),
    subsList: $('#subs-list'),
    connList: $('#conn-list'),
    logout: $('#account-logout'),
  };

  function setMsg(msg){ if (el.feedback) el.feedback.textContent = msg || ''; }
  function show(n){ n.classList.remove('hidden'); n.setAttribute('aria-hidden','false'); }
  function hide(n){ n.classList.add('hidden'); n.setAttribute('aria-hidden','true'); }

  // ✅ Correct email regex (the previous escaped \s was the bug)
  function validEmail(v){ return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v); }

  // Clear message while typing
  el.email?.addEventListener('input', ()=> setMsg(''));

  // Tabs
  function activate(name){
    el.tabs.forEach(t=>{ const a=t.dataset.tab===name; t.classList.toggle('active',a); t.setAttribute('aria-selected',a?'true':'false'); });
    el.tabPanels.forEach(p=>{ const a=p.id===`tab-${name}`; p.classList.toggle('active',a); p.hidden=!a; });
  }
  el.tabs.forEach(t=>t.addEventListener('click',()=>activate(t.dataset.tab)));

  // Try restore session
  fetch(AJAX, {method:'POST', headers:{'Content-Type':'application/x-www-form-urlencoded'},
    body: new URLSearchParams({ action:'webtv_account_get', acc_nonce:NONCE })
  }).then(r=>r.json()).then(d=>{
    console.log('[Accounts] get_account =>', d);
    if (d && d.success){
      postAuthUI(d.email);
      renderTrials(d.trials||[]);
      renderSubs(d.subscriptions||[]);
      renderConnections(d.connections||[]);
    }
  }).catch(()=>{});

  // Send login link
  el.send?.addEventListener('click', async ()=>{
    const email = (el.email.value||'').trim();
    console.log('[Accounts] SEND clicked with:', email);
    if (!validEmail(email)){ setMsg(T('email_required','Please enter a valid email address.')); el.email.focus(); return; }

    setMsg(T('sending','Sending…'));
    try{
      const res = await fetch(AJAX, { method:'POST', headers:{'Content-Type':'application/x-www-form-urlencoded'},
        body: new URLSearchParams({ action:'webtv_account_request', email, acc_nonce:NONCE })
      });
      const data = await res.json();
      console.log('[Accounts] request_link =>', data);
      if (!data || !data.success) throw 0;
      show(el.otpRow); el.otp.focus();
      setMsg(T('sent','Check your inbox for the login link.'));
    }catch(_){ setMsg(T('error_generic','Something went wrong. Please try again.')); }
  });

  // Toggle OTP row
  el.useOtpBtn?.addEventListener('click', ()=>{ show(el.otpRow); el.otp.focus(); });

  // Verify OTP
  el.otpVerify?.addEventListener('click', async ()=>{
    const email = (el.email.value||'').trim();
    const code  = (el.otp.value||'').trim();
    if (!validEmail(email) || code.length<4){ setMsg(T('error_generic','Something went wrong. Please try again.')); return; }
    setMsg(T('sending','Sending…'));
    try{
      const r = await fetch(AJAX, { method:'POST', headers:{'Content-Type':'application/x-www-form-urlencoded'},
        body: new URLSearchParams({ action:'webtv_account_verify', email, code, acc_nonce:NONCE })
      });
      const d = await r.json();
      console.log('[Accounts] verify =>', d);
      if (!d || !d.success) throw 0;
      postAuthUI(d.user.email);
      await loadDashboard();
      setMsg('');
    }catch(_){ setMsg(T('error_generic','Invalid or expired code.')); }
  });

  // Resend link/code
  el.otpResend?.addEventListener('click', ()=> el.send?.click());

  // Logout
  el.logout?.addEventListener('click', async ()=>{
    try{ await fetch(AJAX, {method:'POST', headers:{'Content-Type':'application/x-www-form-urlencoded'},
      body: new URLSearchParams({ action:'webtv_account_logout', acc_nonce:NONCE }) }); }catch(_){}
    hide(el.dashCard); show(el.loginCard);
  });

  function postAuthUI(email){ el.userEmail.textContent=email; hide(el.loginCard); show(el.dashCard); activate('trials'); }
  async function loadDashboard(){
    try{
      const r = await fetch(AJAX, {method:'POST', headers:{'Content-Type':'application/x-www-form-urlencoded'},
        body:new URLSearchParams({ action:'webtv_account_get', acc_nonce:NONCE })
      });
      const d = await r.json();
      if (d && d.success){ renderTrials(d.trials||[]); renderSubs(d.subscriptions||[]); renderConnections(d.connections||[]); }
    }catch(_){}
  }

  function renderTrials(items){
    if (!el.trialsList) return;
    el.trialsList.innerHTML = (items||[]).map(t=>`
      <div class="account-card">
        <div style="display:flex;justify-content:space-between;align-items:center;gap:10px;">
          <div><div style="font-weight:700;">${t.title||'Trial'}</div><div class="muted">Expires: ${t.expires||'—'}</div></div>
          <div style="background:${t.active?'#10b98122':'#ef444422'};border:1px solid ${t.active?'#10b98155':'#ef444466'};color:${t.active?'#34d399':'#f87171'};padding:3px 8px;border-radius:999px;font-size:12px;">${t.active?'Active':'Expired'}</div>
        </div>
      </div>`).join('');
  }
  function renderSubs(items){
    if (!el.subsList) return;
    el.subsList.innerHTML = (items||[]).map(s=>`
      <div class="account-card">
        <div style="display:flex;justify-content:space-between;align-items:center;gap:10px;">
          <div><div style="font-weight:700;">${s.plan||'Subscription'}</div><div class="muted">Expires: ${s.expires||'—'}</div></div>
          <div><button class="btn-outline btn-sm" type="button">Manage</button></div>
        </div>
      </div>`).join('');
  }
  function renderConnections(items){
    if (!el.connList) return;
    if (!items.length){ el.connList.innerHTML=''; return; }
    el.connList.innerHTML = `<table style="width:100%;border-collapse:collapse;font-size:14px;">
      <thead><tr>
        <th style="text-align:left;padding:10px;border-bottom:1px solid rgba(255,255,255,.12)">Device</th>
        <th style="text-align:left;padding:10px;border-bottom:1px solid rgba(255,255,255,.12)">App</th>
        <th style="text-align:left;padding:10px;border-bottom:1px solid rgba(255,255,255,.12)">IP</th>
        <th style="text-align:left;padding:10px;border-bottom:1px solid rgba(255,255,255,.12)">Last Active</th>
        <th style="text-align:left;padding:10px;border-bottom:1px solid rgba(255,255,255,.12)">Actions</th>
      </tr></thead><tbody>` + items.map(row=>`
      <tr><td>${row.device||'—'}</td><td>${row.app||'—'}</td><td>${row.ip||'—'}</td><td>${row.last_active||'—'}</td>
          <td><button class="btn-outline btn-sm" type="button" data-kick="${row.id}">Disconnect</button></td></tr>`).join('') + `</tbody></table>`;
  }
})();
