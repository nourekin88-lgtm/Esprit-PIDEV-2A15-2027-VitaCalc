/*
 * Contrôle de saisie VitaCalc.
 * - Désactive les bulles natives du navigateur (novalidate).
 * - Affiche, sous chaque champ invalide, un seul message en rouge.
 * - Le message disparaît dès que la saisie redevient valide.
 * S'applique à tous les formulaires, sauf ceux marqués data-controle="off"
 * (formulaires d'événements : ils ont leur propre contrôle, déjà sous chaque champ).
 */
(function () {
    'use strict';

    var FIELDS = 'input:not([type=hidden]):not([type=submit]):not([type=button]):not([type=reset]):not([type=image]):not([type=file]), select, textarea';

    function label(field) {
        var text = '';
        if (field.id) {
            var l = document.querySelector('label[for="' + field.id.replace(/"/g, '\\"') + '"]');
            if (l) text = l.textContent;
        }
        return text.replace(/\(facultatif\)|\*/gi, '').trim();
    }

    function number(v) {
        return String(v).replace('.', ',');
    }

    /** Message français correspondant à l'état de validité du champ ('' si valide). */
    function message(field) {
        var v = field.validity;
        var form = field.form;

        if (field.dataset.min !== undefined && field.value !== '') {
            var n = Number(field.value.replace(',', '.'));
            if (isNaN(n)) return 'Saisissez un nombre valide.';
            if (n < Number(field.dataset.min) || n > Number(field.dataset.max)) {
                return 'La valeur doit être comprise entre ' + number(field.dataset.min) + ' et ' + number(field.dataset.max) + '.';
            }
        }
        if (field.type === 'radio') {
            if (field.required && form && !form.querySelector('input[type=radio][name="' + field.name + '"]:checked')) {
                return 'Choisissez une option.';
            }
            return '';
        }
        if (v.customError && field.validationMessage) return field.validationMessage;
        if (v.valueMissing) {
            if (field.type === 'checkbox') return 'Cochez cette case pour continuer.';
            if (field.tagName === 'SELECT') return 'Choisissez une option dans la liste.';
            return 'Ce champ est obligatoire.';
        }
        if (field.type !== 'password' && field.value !== '' && field.value.trim() === '' && field.required) return 'Ce champ est obligatoire.';
        if (v.typeMismatch) {
            if (field.type === 'email') return 'Saisissez une adresse e-mail valide (exemple : nom@domaine.com).';
            if (field.type === 'url') return 'Saisissez une adresse web valide (https://…).';
            return 'Format invalide.';
        }
        if (v.badInput) return 'Saisissez une valeur valide.';
        if (v.tooShort) return 'Saisissez au moins ' + field.minLength + ' caractères (' + field.value.length + ' saisis).';
        if (v.tooLong) return 'Saisissez au plus ' + field.maxLength + ' caractères.';
        if (v.rangeUnderflow) return field.type === 'date' ? 'La date est trop ancienne.' : 'La valeur doit être supérieure ou égale à ' + number(field.min) + '.';
        if (v.rangeOverflow) return field.type === 'date' ? 'La date est trop éloignée.' : 'La valeur doit être inférieure ou égale à ' + number(field.max) + '.';
        if (v.stepMismatch) return 'Saisissez une valeur valide (pas de ' + number(field.step) + ').';
        if (v.patternMismatch) return field.title || 'Le format saisi est incorrect.';

        if (form && field.name === 'confirmation') {
            var pwd = form.querySelector('[name="motDePasse"], [name="mot_de_passe"]');
            if (pwd && field.value !== pwd.value) return 'Les deux mots de passe ne sont pas identiques.';
        }
        return '';
    }

    /** Élément après lequel placer le message (sous le champ, ou sous son conteneur). */
    function anchor(field) {
        if (field.type === 'radio' || field.type === 'checkbox') {
            var box = field.closest('fieldset, .choice-group, .form-field, .form-check, label');
            return box || field;
        }
        return field.closest('.account-password, .input-group') || field;
    }

    function slot(field) {
        var key = field.type === 'radio' ? 'g:' + field.name : null;
        if (field._ctlError && field._ctlError.isConnected) return field._ctlError;
        var el = null;
        if (key && field.form) {
            var other = field.form.querySelector('[data-ctl-for="' + field.name + '"]');
            if (other) el = other;
        }
        if (!el) {
            el = document.createElement('p');
            el.className = 'field-error invalid-feedback ctl-error';
            el.setAttribute('role', 'alert');
            el.setAttribute('data-ctl-for', field.name || '');
            el.id = 'ctl-' + (field.id || field.name || Math.random().toString(36).slice(2));
            var ref = anchor(field);
            ref.parentNode.insertBefore(el, ref.nextSibling);
            if (ref === field.closest('fieldset')) ref.appendChild(el);
        }
        field._ctlError = el;
        return el;
    }

    function show(field, text) {
        var el = slot(field);
        el.textContent = text;
        el.hidden = false;
        field.setAttribute('aria-invalid', 'true');
        field.setAttribute('aria-describedby', el.id);
        field.classList.add('ctl-invalid', 'is-invalid');
        // un éventuel message serveur est remplacé par le message en rouge
        var server = field.parentNode && field.parentNode.querySelector('.field-error:not(.ctl-error)');
        if (server) server.hidden = true;
    }

    function clear(field) {
        var el = field._ctlError || (field.form && field.name ? field.form.querySelector('[data-ctl-for="' + field.name + '"]') : null);
        if (el) { el.hidden = true; el.textContent = ''; }
        field.removeAttribute('aria-invalid');
        field.classList.remove('ctl-invalid', 'is-invalid');
    }

    function validateField(field) {
        var text = field.disabled ? '' : message(field);
        if (text) { show(field, text); return false; }
        clear(field);
        return true;
    }

    /** Valide tous les champs d'un formulaire (ou d'un conteneur) ; renvoie le premier champ invalide ou null. */
    function validate(scope) {
        var first = null;
        scope.querySelectorAll(FIELDS).forEach(function (field) {
            if (field.closest('[hidden]') && !field.closest('[data-signup-step]')) return;
            if (!validateField(field) && !first) first = field;
        });
        return first;
    }

    function init(form) {
        if (form.dataset.controle === 'off' || form.getAttribute('role') === 'search' || form._ctl) return;
        form._ctl = true;
        form.noValidate = true;

        form.addEventListener('submit', function (event) {
            if (event.defaultPrevented || form.hasAttribute('data-signup')) return; // le parcours en étapes a son propre déclencheur
            var first = validate(form);
            if (first) {
                event.preventDefault();
                event.stopImmediatePropagation();
                first.focus({ preventScroll: false });
            }
        }, true);

        form.addEventListener('input', function (event) {
            var f = event.target;
            if (f.matches && f.matches(FIELDS) && (f.classList.contains('ctl-invalid'))) validateField(f);
        });
        form.addEventListener('change', function (event) {
            var f = event.target;
            if (f.matches && f.matches(FIELDS)) {
                if (f.type === 'radio' && form) {
                    form.querySelectorAll('input[type=radio][name="' + f.name + '"]').forEach(clear);
                } else if (f.classList.contains('ctl-invalid')) validateField(f);
            }
        });
        form.addEventListener('blur', function (event) {
            var f = event.target;
            if (f.matches && f.matches(FIELDS) && f.type !== 'radio' && f.value !== '') validateField(f);
        }, true);
    }

    function boot() {
        document.querySelectorAll('form').forEach(init);
    }

    window.controleSaisie = { validate: validate, validateField: validateField, init: init };
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', boot); else boot();
})();
