(function(){
  if (window.__o1ScrollTopInit) return;
  window.__o1ScrollTopInit = true;

  function ready(fn){ if (document.readyState !== 'loading') fn(); else document.addEventListener('DOMContentLoaded', fn); }

  ready(function(){
    // Hide known duplicate buttons (defensive)
    [
      '#scrollUp','.scroll-to-top','.scrollTop','.scrolltop','.scroll-up','.scrollup',
      '.to-top','.totop','.go-top','.gotop',
      '.back-to-top','.backtotop','#back-to-top','#toTop',
      '.wpfront-scroll-top-container','.wpfront-scroll-top',
      '.e-scroll-to-top','.elementor-button[href*="#top"]','a[href="#top"]','a[href*="#top"].scroll','a[href*="back-to-top"]'
    ].forEach(function(sel){
      document.querySelectorAll(sel).forEach(function(el){ el.style.display='none'; });
    });

    // Create our button
    var btn = document.createElement('button');
    btn.id = 'o1-scrolltop';
    btn.type = 'button';
    btn.setAttribute('aria-label','Scroll to top');
    btn.innerHTML = '<span class="o1-icon"><i class="fa-solid fa-chevron-up" aria-hidden="true"></i></span>';
    document.body.appendChild(btn);

    var showing = false, ticking = false;

    function maxScrollable(){
      var b = document.body, h = document.documentElement;
      var docH = Math.max(b.scrollHeight, b.offsetHeight, h.clientHeight, h.scrollHeight, h.offsetHeight);
      return Math.max(1, docH - window.innerHeight);
    }

    function update(){
      var max = maxScrollable();
      var y   = window.scrollY || window.pageYOffset || 0;
      var p   = Math.min(1, Math.max(0, y / max));           // 0..1
      var deg = (p * 360).toFixed(2) + 'deg';                 // CSS var for conic ring
      btn.style.setProperty('--o1-stt-deg', deg);

      if (y > 200){
        if (!showing){ btn.classList.add('show'); showing = true; }
      } else if (showing){
        btn.classList.remove('show'); showing = false;
      }
      ticking = false;
    }

    function onScroll(){ if (!ticking){ ticking = true; requestAnimationFrame(update); } }
    function onResize(){ update(); }

    window.addEventListener('scroll', onScroll, { passive:true });
    window.addEventListener('resize', onResize);
    window.addEventListener('orientationchange', onResize);

    btn.addEventListener('click', function(){
      try{ window.scrollTo({ top: 0, behavior: 'smooth' }); }
      catch(e){ window.scrollTo(0,0); }
    });

    btn.addEventListener('keydown', function(e){
      if (e.key === 'Enter' || e.key === ' '){ e.preventDefault(); btn.click(); }
    });

    // Initial paint
    update();

    // If the page basically doesn’t scroll, remove the button
    setTimeout(function(){ if (maxScrollable() < 10) btn.style.display = 'none'; }, 120);
  });
})();
