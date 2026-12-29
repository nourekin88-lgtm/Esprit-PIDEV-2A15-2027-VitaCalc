const accountPassword = document.getElementById('motDePasse');
const passwordToggle = document.querySelector('[data-password-toggle]');

if (accountPassword && passwordToggle) {
    passwordToggle.hidden = false;
    passwordToggle.addEventListener('click', () => {
        const visible = accountPassword.type === 'password';
        accountPassword.type = visible ? 'text' : 'password';
        passwordToggle.setAttribute('aria-pressed', String(visible));
        passwordToggle.setAttribute('aria-label', visible ? 'Masquer le mot de passe' : 'Afficher le mot de passe');
    });

    if (accountPassword.hasAttribute('data-password-rules')) {
        const rules = {
            length: (password) => Array.from(password).length >= 8,
            uppercase: (password) => /\p{Lu}/u.test(password),
            symbol: (password) => /[\p{P}\p{S}]/u.test(password),
        };
        const bars = document.querySelectorAll('.account-strength i');
        accountPassword.addEventListener('input', () => {
            let passed = 0;
            for (const [name, check] of Object.entries(rules)) {
                const valid = check(accountPassword.value);
                document.querySelector(`[data-rule="${name}"]`).classList.toggle('is-met', valid);
                passed += Number(valid);
            }
            bars.forEach((bar, index) => bar.classList.toggle('is-met', index < passed));
        });
    }
}
