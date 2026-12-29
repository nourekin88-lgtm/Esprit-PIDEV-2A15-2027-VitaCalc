/* Menu du compte : se ferme au clic extérieur, à la touche Échap et quand le focus le quitte. */
(function () {
    'use strict';

    document.querySelectorAll('[data-account-menu]').forEach(function (menu) {
        function close(returnFocus) {
            if (!menu.open) return;
            menu.open = false;
            if (returnFocus) menu.querySelector('summary').focus();
        }

        document.addEventListener('click', function (event) {
            if (!menu.contains(event.target)) close(false);
        });
        menu.addEventListener('keydown', function (event) {
            if (event.key === 'Escape') close(true);
        });
        menu.addEventListener('focusout', function (event) {
            if (menu.open && event.relatedTarget && !menu.contains(event.relatedTarget)) close(false);
        });
    });
}());
