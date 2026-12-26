/**
 * Affiche un bandeau si le navigateur est trop ancien pour l'application.
 *
 * Écrit volontairement en JavaScript ancien (ES5) : ce fichier doit fonctionner
 * là où les autres scripts échouent.
 */
(function () {
    var CLOSED_KEY = 'anac.navigateurObsolete.ferme';
    var banner = document.getElementById('browser-outdated');

    // Teste la syntaxe plutôt que le nom du navigateur, souvent trompeur.
    function isRecent() {
        try {
            new Function('o', 'return o?.a');
            return true;
        } catch (e) {
            return false;
        }
    }

    function wasClosed() {
        try { return sessionStorage.getItem(CLOSED_KEY) === '1'; } catch (e) { return false; }
    }

    if (!banner || isRecent() || wasClosed()) {
        return;
    }

    banner.style.display = 'block';
    document.getElementById('browser-outdated-close').onclick = function () {
        banner.style.display = 'none';
        try { sessionStorage.setItem(CLOSED_KEY, '1'); } catch (e) { /* stockage indisponible */ }
    };
})();
