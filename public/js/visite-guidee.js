/**
 * Visite guidée : bulles d'aide affichées à la première visite d'une page.
 *
 * Les étapes viennent de layouts/includes/visite-guidee.blade.php. Une étape dont
 * l'élément est absent ou masqué est ignorée. La visite terminée ou passée est
 * mémorisée dans le navigateur, par compte.
 */
(function () {
    'use strict';

    var root = document.getElementById('visiteGuidee');
    var steps = JSON.parse(root.dataset.etapes);
    var spot = root.querySelector('.visite__repere');
    var bubble = root.querySelector('.visite__bulle');
    var title = root.querySelector('.visite__titre');
    var text = root.querySelector('.visite__texte');
    var progress = root.querySelector('.visite__progression');
    var previous = root.querySelector('[data-visite-precedent]');
    var next = root.querySelector('[data-visite-suivant]');
    var skip = root.querySelector('[data-visite-passer]');

    var active = [];
    var index = 0;
    var previousFocus = null;

    function seen() {
        try { return localStorage.getItem(root.dataset.cle) === '1'; } catch (e) { return true; }
    }

    function remember() {
        try { localStorage.setItem(root.dataset.cle, '1'); } catch (e) { /* stockage indisponible */ }
    }

    // Premier élément visible correspondant à l'étape.
    function target(step) {
        return Array.prototype.find.call(document.querySelectorAll(step.cible), function (element) {
            return element.getClientRects().length > 0;
        });
    }

    // Place le repère sur l'élément et la bulle dessous, ou dessus si la place manque.
    // Répété à chaque image : l'élément peut encore bouger (défilement, animation, rotation).
    function place() {
        if (root.hidden) {
            return;
        }
        requestAnimationFrame(place);
        var rect = active[index].element.getBoundingClientRect();
        var margin = 12;

        spot.style.top = (rect.top - 6) + 'px';
        spot.style.left = (rect.left - 6) + 'px';
        spot.style.width = (rect.width + 12) + 'px';
        spot.style.height = (rect.height + 12) + 'px';

        var top = rect.bottom + margin + 6;
        if (top + bubble.offsetHeight > window.innerHeight - margin) {
            top = rect.top - bubble.offsetHeight - margin - 6;
        }
        top = Math.min(top, window.innerHeight - bubble.offsetHeight - margin);
        var left = Math.min(rect.left, document.documentElement.clientWidth - bubble.offsetWidth - margin);

        bubble.style.top = Math.max(margin, top) + 'px';
        bubble.style.left = Math.max(margin, left) + 'px';
    }

    function show(position) {
        index = position;
        var step = active[index];
        var last = index === active.length - 1;

        title.textContent = step.titre;
        text.textContent = step.texte;
        progress.textContent = root.dataset.progression.replace(':n', index + 1).replace(':total', active.length);
        previous.hidden = index === 0;
        skip.hidden = last;
        next.textContent = last ? root.dataset.terminer : root.dataset.suivant;

        step.element.scrollIntoView({ block: 'center', inline: 'nearest' });
        next.focus({ preventScroll: true });
    }

    function start() {
        active = steps.map(function (step) {
            return { titre: step.titre, texte: step.texte, element: target(step) };
        }).filter(function (step) { return step.element; });

        if (active.length === 0) {
            return;
        }
        previousFocus = document.activeElement;
        root.hidden = false;
        show(0);
        place();
    }

    function close() {
        root.hidden = true;
        remember();
        if (previousFocus && previousFocus.focus) {
            previousFocus.focus({ preventScroll: true });
        }
    }

    // Garde le parcours au clavier dans la bulle.
    function trapFocus(event) {
        var buttons = Array.prototype.filter.call(bubble.querySelectorAll('button'), function (button) {
            return !button.hidden;
        });
        var edge = event.shiftKey ? buttons[0] : buttons[buttons.length - 1];
        if (document.activeElement === edge || buttons.indexOf(document.activeElement) === -1) {
            event.preventDefault();
            (event.shiftKey ? buttons[buttons.length - 1] : buttons[0]).focus();
        }
    }

    next.addEventListener('click', function () {
        if (index === active.length - 1) {
            close();
        } else {
            show(index + 1);
        }
    });
    previous.addEventListener('click', function () { show(index - 1); });
    skip.addEventListener('click', close);
    document.addEventListener('keydown', function (event) {
        if (root.hidden) {
            return;
        }
        if (event.key === 'Escape') {
            close();
        } else if (event.key === 'Tab') {
            trapFocus(event);
        }
    });

    Array.prototype.forEach.call(document.querySelectorAll('[data-visite-revoir]'), function (button) {
        button.addEventListener('click', function () { setTimeout(start, 0); }); // Après la fermeture du menu.
    });

    window.addEventListener('load', function () {
        setTimeout(function () {
            // Une fenêtre déjà ouverte (erreur de saisie, par exemple) passe avant la visite.
            if (!seen() && root.hidden && !document.querySelector('.modal.show')) {
                start();
            }
        }, 500);
    });
})();
