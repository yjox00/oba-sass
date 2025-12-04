// disable-inspect.js
(function () {
  // Disable right-click
  document.addEventListener('contextmenu', e => e.preventDefault());

  // Block F12, Ctrl+Shift+I/J, Ctrl+U
  document.addEventListener('keydown', e => {
    const key = e.key.toLowerCase();
    if (
      e.key === 'F12' ||
      (e.ctrlKey && e.shiftKey && (key === 'i' || key === 'j')) ||
      (e.ctrlKey && key === 'u')
    ) {
      e.preventDefault();
      e.stopPropagation();
    }
  });

  // Basic devtools detection (closes page silently)
  setInterval(() => {
    const wDiff = window.outerWidth - window.innerWidth > 160;
    const hDiff = window.outerHeight - window.innerHeight > 160;
    if (wDiff || hDiff) {
      window.close();
    }
  }, 1000);
})();
