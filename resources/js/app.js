// Copy buttons: <button data-copy="#id"> copies the text of that element. No inline script on the site (its CSP forbids it).
document.addEventListener('click', async (event) => {
    const button = event.target.closest('[data-copy]');
    if (!button) return;
    const source = document.querySelector(button.dataset.copy);
    if (!source) return;
    try {
        await navigator.clipboard.writeText(source.textContent.trim());
        const label = button.textContent;
        button.textContent = 'Copied';
        setTimeout(() => { button.textContent = label; }, 1500);
    } catch {
        // the text stays selectable: copying by hand still works
    }
});

// Light and dark. The page already has the stored choice (public/theme-init.js ran first); this is the button.
const root = document.documentElement;
const isDark = () => {
    const chosen = root.getAttribute('data-theme');
    return chosen ? chosen === 'dark' : window.matchMedia('(prefers-color-scheme: dark)').matches;
};
const paintToggles = () => {
    const dark = isDark();
    for (const button of document.querySelectorAll('[data-theme-toggle]')) {
        button.setAttribute('aria-pressed', String(dark));
        button.setAttribute('aria-label', dark ? 'Switch to light mode' : 'Switch to dark mode');
        button.querySelector('[data-theme-label]').textContent = dark ? 'Light mode' : 'Dark mode';
        button.querySelector('[data-icon=moon]').hidden = dark;
        button.querySelector('[data-icon=sun]').hidden = !dark;
    }
};
document.addEventListener('click', (event) => {
    if (!event.target.closest('[data-theme-toggle]')) return;
    const next = isDark() ? 'light' : 'dark';
    root.setAttribute('data-theme', next);
    try { localStorage.setItem('mp-theme', next); } catch { /* the choice just is not remembered */ }
    paintToggles();
});
window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', paintToggles);
paintToggles();

// A form that was sent shows that it was: its button is disabled and says what is going on, so that nobody waits at a
// page that seems to do nothing (or sends it twice). <button data-busy="Creating project…"> says it in its own words.
document.addEventListener('submit', (event) => {
    if (event.defaultPrevented) return;
    const form = event.target;
    for (const button of form.querySelectorAll('button:not([type=button]), input[type=submit]')) {
        if (button.dataset.original === undefined) button.dataset.original = button.textContent;
        button.textContent = button.dataset.busy || 'Please wait…';
        button.disabled = true;
        button.setAttribute('aria-busy', 'true');
    }
});

// Coming back with the Back button shows the page as it was left: the buttons must work again.
window.addEventListener('pageshow', () => {
    for (const button of document.querySelectorAll('button[data-original]')) {
        button.textContent = button.dataset.original;
        button.disabled = false;
        button.removeAttribute('aria-busy');
    }
});

// Forms that ask "are you sure": <form data-confirm="Switch the project off?">
document.addEventListener('submit', (event) => {
    const message = event.target.dataset?.confirm;
    if (message && !window.confirm(message)) event.preventDefault();
});
