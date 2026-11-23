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

// Forms that ask "are you sure": <form data-confirm="Switch the project off?">
document.addEventListener('submit', (event) => {
    const message = event.target.dataset?.confirm;
    if (message && !window.confirm(message)) event.preventDefault();
});
