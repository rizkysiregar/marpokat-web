// Runs before the page is painted, so the page never flashes the other mode.
// Light by default: without a stored choice the page is light whatever the system prefers. Dark only when the person
// chose it with the theme toggle (stored under `mp-theme`).
// Each app serves a copy of this file at /theme-init.js (an external script: the CSP allows no inline script).
try {
  var mode = localStorage.getItem('mp-theme')
  document.documentElement.setAttribute('data-theme', mode === 'dark' ? 'dark' : 'light')
} catch (e) {
  // storage blocked: light, the default
  document.documentElement.setAttribute('data-theme', 'light')
}
