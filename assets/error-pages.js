document.addEventListener('DOMContentLoaded', () => {
    const back = document.querySelector('.author-error-back');
    if (!back || window.history.length < 2) return;
    back.hidden = false;
    back.addEventListener('click', () => window.history.back());
});
