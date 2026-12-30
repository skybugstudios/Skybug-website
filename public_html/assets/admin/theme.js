/* Runs before the page draws, so the panel never flashes the wrong theme. */
(() => {
  let t = null;
  try { t = localStorage.getItem('panel-theme'); } catch {}
  document.documentElement.dataset.theme = t || (matchMedia('(prefers-color-scheme:dark)').matches ? 'dark' : 'light');
})();
