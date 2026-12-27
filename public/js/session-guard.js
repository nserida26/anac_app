/**
 * Garde de session : expiration après inactivité et bouton « Retour ».
 *
 * Le serveur reste seul juge de l'expiration (middleware ExpireInactiveSession).
 * Ce script lui signale l'activité réelle, pour ne pas couper une longue saisie,
 * avertit l'utilisateur peu avant l'échéance et quitte la page affichée lorsque
 * le délai est dépassé.
 */
(function () {
    'use strict';

    var config = document.currentScript.dataset;
    var TIMEOUT = parseInt(config.timeout, 10) * 1000;
    var WARNING = Math.min(2 * 60 * 1000, TIMEOUT / 2); // Avertissement 2 minutes avant l'échéance.
    var PING_INTERVAL = 60 * 1000;
    var CHECK_INTERVAL = 15 * 1000;
    var STORAGE_KEY = 'anac.derniereActivite';

    var lastActivity = Date.now();
    var lastPing = Date.now(); // Le chargement de la page vaut activité côté serveur.
    var leaving = false;

    var dialog = document.getElementById('sessionWarning');
    var countdown = document.getElementById('sessionWarningCountdown');
    var stayButton = document.getElementById('sessionWarningStay');
    var countdownTimer = null;
    var previousFocus = null;

    // localStorage partage l'activité entre les onglets d'une même session.
    function save(time) {
        lastActivity = time;
        try { localStorage.setItem(STORAGE_KEY, String(time)); } catch (e) { /* stockage indisponible */ }
    }

    function read() {
        try {
            return Math.max(lastActivity, parseInt(localStorage.getItem(STORAGE_KEY), 10) || 0);
        } catch (e) {
            return lastActivity;
        }
    }

    function remaining() {
        return read() + TIMEOUT - Date.now();
    }

    // Ferme la session côté serveur, puis affiche la connexion avec un message.
    function expire() {
        if (!leaving) {
            leaving = true;
            window.location.replace(config.expiredUrl);
        }
    }

    function openWarning() {
        if (countdownTimer !== null) {
            return;
        }
        previousFocus = document.activeElement;
        dialog.hidden = false;
        stayButton.focus();
        countdownTimer = setInterval(check, 1000);
    }

    function closeWarning() {
        if (countdownTimer === null) {
            return;
        }
        clearInterval(countdownTimer);
        countdownTimer = null;
        dialog.hidden = true;
        if (previousFocus && previousFocus.focus) {
            previousFocus.focus();
        }
    }

    /**
     * Quitte la page, affiche l'avertissement ou le referme selon le temps restant.
     *
     * @returns {boolean} Vrai tant que l'activité prolonge encore la session.
     */
    function check() {
        var left = remaining();

        if (left <= 0) {
            expire();
            return false;
        }
        if (left > WARNING) {
            closeWarning(); // L'utilisateur a pu répondre depuis un autre onglet.
            return true;
        }

        openWarning();
        var seconds = Math.ceil(left / 1000);
        countdown.textContent = Math.floor(seconds / 60) + ':' + ('0' + seconds % 60).slice(-2);
        return false;
    }

    // Vérification régulière. Une activité trop récente pour avoir été signalée l'est
    // ici : le serveur n'expire ainsi jamais avant l'échéance affichée.
    function tick() {
        if (check() && lastActivity > lastPing && Date.now() - lastPing >= PING_INTERVAL) {
            ping();
        }
    }

    function ping(onSuccess) {
        lastPing = Date.now();
        fetch(config.activityUrl, {
            method: 'POST',
            credentials: 'same-origin',
            headers: { 'X-CSRF-TOKEN': config.token, 'Accept': 'application/json' }
        }).then(function (response) {
            if (response.status === 401) {
                expire();
            } else if ((response.redirected || response.status === 419) && !leaving) {
                // Session fermée ou rouverte depuis un autre onglet : ne pas la
                // fermer, laisser le serveur décider de la page à afficher.
                leaving = true;
                window.location.reload();
            } else if (response.ok && onSuccess) {
                onSuccess();
            }
        }).catch(function () { /* réseau coupé : nouvel essai à la prochaine activité */ });
    }

    // L'avertissement ne se referme qu'une fois la session prolongée par le serveur.
    function stay() {
        ping(function () {
            save(Date.now());
            closeWarning();
        });
    }

    function onActivity() {
        // Vérifié d'abord : bouger la souris ne ranime pas une session expirée et ne
        // répond pas à l'avertissement.
        if (leaving || !check()) {
            return;
        }
        var now = Date.now();
        if (now - lastActivity >= 1000) {
            save(now);
        }
        if (now - lastPing >= PING_INTERVAL) {
            ping();
        }
    }

    // Page restaurée depuis la mémoire du navigateur : la redemander au serveur.
    window.addEventListener('pageshow', function (event) {
        if (event.persisted) {
            window.location.reload();
        }
    });

    stayButton.addEventListener('click', stay);
    // Une fenêtre Bootstrap ouverte dessous reprendrait sinon le focus.
    dialog.addEventListener('focusin', function (event) { event.stopPropagation(); });
    dialog.addEventListener('keydown', function (event) {
        event.stopPropagation();
        if (event.key === 'Tab') {
            event.preventDefault(); // Un seul élément atteignable.
        } else if (event.key === 'Escape') {
            stay();
        }
    });

    save(lastActivity);
    ['mousemove', 'mousedown', 'keydown', 'scroll', 'touchstart'].forEach(function (name) {
        document.addEventListener(name, onActivity, { passive: true, capture: true });
    });
    document.addEventListener('visibilitychange', function () {
        if (!document.hidden) {
            check();
        }
    });
    setInterval(tick, CHECK_INTERVAL);
})();
