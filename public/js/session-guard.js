/**
 * Garde de session : expiration après inactivité et bouton « Retour ».
 *
 * Le serveur reste seul juge de l'expiration (middleware ExpireInactiveSession).
 * Ce script lui signale l'activité réelle, pour ne pas couper une longue saisie,
 * et quitte la page affichée lorsque le délai est dépassé.
 */
(function () {
    'use strict';

    var config = document.currentScript.dataset;
    var TIMEOUT = parseInt(config.timeout, 10) * 1000;
    var PING_INTERVAL = 60 * 1000;
    var CHECK_INTERVAL = 15 * 1000;
    var STORAGE_KEY = 'anac.derniereActivite';

    var lastActivity = Date.now();
    var lastPing = Date.now(); // Le chargement de la page vaut activité côté serveur.
    var leaving = false;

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

    // Ferme la session côté serveur, puis affiche la connexion avec un message.
    function expire() {
        if (!leaving) {
            leaving = true;
            window.location.replace(config.expiredUrl);
        }
    }

    function leaveIfExpired() {
        if (Date.now() - read() >= TIMEOUT) {
            expire();
            return true;
        }
        return false;
    }

    function ping() {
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
            }
        }).catch(function () { /* réseau coupé : nouvel essai à la prochaine activité */ });
    }

    function onActivity() {
        // Vérifié d'abord : bouger la souris ne ranime pas une session expirée.
        if (leaving || leaveIfExpired()) {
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

    save(lastActivity);
    ['mousemove', 'mousedown', 'keydown', 'scroll', 'touchstart'].forEach(function (name) {
        document.addEventListener(name, onActivity, { passive: true, capture: true });
    });
    document.addEventListener('visibilitychange', function () {
        if (!document.hidden) {
            leaveIfExpired();
        }
    });
    setInterval(leaveIfExpired, CHECK_INTERVAL);
})();
