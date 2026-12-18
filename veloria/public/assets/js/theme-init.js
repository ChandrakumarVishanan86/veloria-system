/* Runs before first paint to avoid a flash of the wrong theme. */
(function () {
  try {
    var saved = localStorage.getItem('veloria-theme');
    document.documentElement.setAttribute('data-theme', saved === 'light' ? 'light' : 'dark');
  } catch (e) {
    document.documentElement.setAttribute('data-theme', 'dark');
  }
})();
