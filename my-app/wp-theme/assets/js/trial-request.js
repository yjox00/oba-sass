document.addEventListener('DOMContentLoaded', function () {
  const form = document.getElementById('o1-trial-form');
  if (!form || typeof o1trial === 'undefined') return;

  const nameEl    = document.getElementById('trial-name');
  const emailEl   = document.getElementById('trial-email');
  const deviceEl  = document.getElementById('trial-device');
  const notesEl   = document.getElementById('trial-notes');

  const recWrap   = document.getElementById('o1-recaptcha');
  const recErr    = document.getElementById('o1-recaptcha-error');

  // ----- intl-tel-input (WhatsApp) -----
  const waInput = document.getElementById('trial-wa');
  const waHidden = document.getElementById('trial-wa-e164');
  let iti = null;

  if (waInput && window.intlTelInput) {
    iti = window.intlTelInput(waInput, {
      initialCountry: (o1trial.initial_iso2 || 'us'),
      separateDialCode: true,
      utilsScript: (window.intlTelInputUtils ? null : undefined), // already enqueued utils separately
      autoPlaceholder: "off",
      preferredCountries: [o1trial.initial_iso2 || 'us', 'us', 'gb', 'ca', 'fr', 'de', 'it', 'es'],
    });
  }

  // ----- Choices.js (Device select) -----
  if (window.Choices && deviceEl) {
    new Choices(deviceEl, {
      searchEnabled: false,
      itemSelectText: '',
      shouldSort: false,
      classNames: {
        containerOuter: 'choices w-full',
      }
    });
  }

  // UI helpers
  function showOverlay(txt){
    if (document.getElementById('o1-overlay')) return;
    const el = document.createElement('div');
    el.id = 'o1-overlay';
    el.innerHTML = `
      <div class="back" style="position:fixed;inset:0;background:rgba(15,16,24,.86);backdrop-filter:blur(4px)"></div>
      <div class="modal" style="position:fixed;inset:0;display:flex;align-items:center;justify-content:center;z-index:999999">
        <div style="background:#0f1220;border:1.5px solid rgba(255,255,255,.18);border-radius:14px;padding:22px 26px;min-width:280px;text-align:center;color:#cdd5ff">
          <div class="spinner" style="width:58px;height:58px;margin:0 auto 10px;border-radius:50%;border:5px solid rgba(164,178,255,.18);border-top-color:#9aa5ff;animation:spin 1.05s linear infinite"></div>
          <div>${txt||''}</div>
        </div>
      </div>
      <style>@keyframes spin{to{transform:rotate(360deg)}}</style>
    `;
    document.body.appendChild(el);
  }
  function hideOverlay(){ const el = document.getElementById('o1-overlay'); if (el) el.remove(); }

  function fieldError(input, msg){
    const wrap = input ? input.closest('div') : null;
    const errDiv = wrap ? wrap.querySelector('.form-error') : null;
    if (errDiv){ errDiv.textContent = msg; errDiv.classList.remove('hidden'); }
    if (input){ input.classList.add('input-shake'); setTimeout(()=>input.classList.remove('input-shake'), 360); }
  }
  function clearErrors(){
    form.querySelectorAll('.form-error').forEach(d=>{ d.classList.add('hidden'); d.textContent=''; });
  }
  function isEmail(v){ return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(String(v).trim()); }

  form.addEventListener('submit', function(e){
    e.preventDefault();
    clearErrors();

    const name   = (nameEl.value || '').trim();
    const email  = (emailEl.value || '').trim();
    const device = (deviceEl.value || '').trim();
    const notes  = (notesEl && notesEl.value) ? notesEl.value.trim() : '';

    // WhatsApp (optional)
    let waE164 = '';
    if (iti && waInput.value.trim() !== '') {
      if (iti.isValidNumber()) {
        waE164 = iti.getNumber(); // E.164
      } else {
        fieldError(waInput, o1trial.strings.err_wa);
        waInput.focus();
        return;
      }
    }
    if (waHidden) waHidden.value = waE164;

    // reCAPTCHA (if enabled)
    const hasCaptcha = !!(o1trial.captcha_enabled && window.grecaptcha && recWrap && recWrap.getAttribute('data-sitekey'));
    const rec = hasCaptcha ? grecaptcha.getResponse() : '';

    // Validate with shakes + red messages
    let ok = true;
    if (!name){ fieldError(nameEl, o1trial.strings.err_name); nameEl.focus(); ok = false; }
    if (ok && (!email || !isEmail(email))){ fieldError(emailEl, o1trial.strings.err_email); emailEl.focus(); ok = false; }
    if (ok && !device){ fieldError(deviceEl, o1trial.strings.err_device); deviceEl.focus(); ok = false; }
    if (ok && hasCaptcha && !rec){
      if (recErr){ recErr.textContent = o1trial.strings.err_captcha; recErr.classList.remove('hidden'); }
      if (recWrap){ recWrap.classList.add('input-shake'); setTimeout(()=>recWrap.classList.remove('input-shake'), 360); }
      ok = false;
    }
    if (!ok) return;

    // Build payload
    const fd = new FormData(form);
    fd.set('name', name);
    fd.set('email', email);
    fd.set('device', device);
    fd.set('notes', notes);
    if (waE164) fd.set('whatsapp', waE164);
    if (hasCaptcha) fd.set('g-recaptcha-response', rec);

    const btn = form.querySelector('button[type="submit"]');
    if (btn){ btn.disabled = true; const span = btn.querySelector('span'); if (span) span.textContent = o1trial.strings.sending; }

    showOverlay(o1trial.strings.sending);

    fetch(o1trial.ajax, { method:'POST', body:fd, credentials:'same-origin' })
      .then(r => r.json())
      .then(data => {
        hideOverlay();
        if (btn){ btn.disabled = false; const span = btn.querySelector('span'); if (span) span.textContent = o1trial.strings.send; }
        if (data && data.success){
          window.location.href = o1trial.redirect_url || o1trial.pricing_url;
        } else {
          if (recErr){ recErr.textContent = (data && data.message) ? data.message : o1trial.strings.err_general; recErr.classList.remove('hidden'); }
          if (window.grecaptcha && hasCaptcha) grecaptcha.reset();
        }
      })
      .catch(() => {
        hideOverlay();
        if (btn){ btn.disabled = false; const span = btn.querySelector('span'); if (span) span.textContent = o1trial.strings.send; }
        if (recErr){ recErr.textContent = o1trial.strings.err_general; recErr.classList.remove('hidden'); }
        if (window.grecaptcha && hasCaptcha) grecaptcha.reset();
      });
  });
});
