// Replaces inline onsubmit="..." handlers, which the Content-Security-Policy blocks.
document.addEventListener('submit', (event) => {
    const message = event.target.dataset.confirm;

    if (message && !window.confirm(message)) {
        event.preventDefault();
    }
});

document.addEventListener('click', (event) => {
    if (event.target.closest('[data-back]')) {
        event.preventDefault();
        window.history.back();
    }
});
