/**
 * csrf.js — Gestion du jeton CSRF pour les requêtes fetch
 */
(function () {
    const token = document.querySelector('meta[name="csrf-token"]')?.content || '';
    const origFetch = window.fetch;
    window.fetch = function (input, init = {}) {
        const method = (init.method || (input instanceof Request ? input.method : 'GET')).toUpperCase();
        if (!['GET', 'HEAD', 'OPTIONS'].includes(method)) {
            const headers = new Headers(init.headers || (input instanceof Request ? input.headers : undefined));
            headers.set('X-CSRF-Token', token);
            init = { ...init, headers };
        }
        return origFetch.call(this, input, init);
    };
})();