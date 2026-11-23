// Runs before the page is painted, so that a person who chose a mode does not see the other one flash.
// No choice stored: nothing is set and the theme follows the system (prefers-color-scheme).
try {
    var mode = localStorage.getItem('mp-theme');
    if (mode === 'light' || mode === 'dark') document.documentElement.setAttribute('data-theme', mode);
} catch (e) { /* storage blocked: the system's choice stands */ }
