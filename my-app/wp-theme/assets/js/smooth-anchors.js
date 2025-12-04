(function () {
  // ====== CONFIG ======
  // If you have a sticky header, put its height here (px). Adjust as needed.
  var HEADER_OFFSET = 80;

  // Utility: get Y position for a target element minus header offset
  function targetTop(el) {
    var top = 0;
    while (el) { top += el.offsetTop; el = el.offsetParent; }
    return Math.max(0, top - HEADER_OFFSET);
  }

  // Smooth scroll to a hash on this page
  function smoothToHash(hash, updateHistory) {
    if (!hash || hash === '#') return;
    var id = decodeURIComponent(hash.replace(/^#/, ''));
    var el = document.getElementById(id) || document.querySelector('[name="'+id+'"]');
    if (!el) return;

    window.scrollTo({ top: targetTop(el), behavior: 'smooth' });

    // Optionally keep the hash synced without "jumping"
    if (updateHistory) {
      if (history.replaceState) history.replaceState(null, '', '#'+id);
      else location.hash = id;
    }
  }

  // Handle clicks on same-page anchors
  document.addEventListener('click', function (e) {
    var a = e.target.closest('a[href*="#"]');
    if (!a || a.hasAttribute('data-no-smooth')) return;

    // Ignore dummy hashes
    var href = a.getAttribute('href');
    if (href === '#' || href === '#0') return;

    // Only intercept if link is same page (same path & host) or pure hash
    var url = new URL(href, location.href);
    var samePage = (url.pathname.replace(/\/+$/, '') === location.pathname.replace(/\/+$/, '')) &&
                   (url.hostname === location.hostname);

    if (samePage && url.hash) {
      var id = url.hash;
      var el = document.getElementById(id.slice(1)) || document.querySelector('[name="'+id.slice(1)+'"]');
      if (el) {
        e.preventDefault();
        smoothToHash(id, true);
      }
    }
    // If the link goes to another page (e.g. your home with #pricing),
    // let the navigation happen; the on-load handler below will smooth-scroll after page load.
  });

  // On page load: if there is a hash, smooth-scroll to it (use a small delay to ensure layout is ready)
  window.addEventListener('load', function () {
    if (location.hash.length > 1) {
      setTimeout(function(){ smoothToHash(location.hash, false); }, 10);
    }
  });

  // If your header height changes on resize (responsive), adjust scroll position on hashchange
  window.addEventListener('hashchange', function () {
    if (location.hash.length > 1) smoothToHash(location.hash, false);
  });
})();