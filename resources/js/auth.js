function initPasswordToggles() {
    document.querySelectorAll('[data-password-toggle]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const field = btn.closest('.password-field');
            const input = field ? field.querySelector('input') : null;
            if (!input) return;

            const willShow = input.type === 'password';
            input.type = willShow ? 'text' : 'password';

            btn.querySelector('.icon-eye').classList.toggle('d-none', willShow);
            btn.querySelector('.icon-eye-off').classList.toggle('d-none', !willShow);
            btn.setAttribute('aria-label', willShow ? 'Hide password' : 'Show password');
            btn.setAttribute('aria-pressed', String(willShow));
        });
    });
}

document.addEventListener('DOMContentLoaded', () => {
    initPasswordToggles();
});
