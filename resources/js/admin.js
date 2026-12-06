// Admin pages do not download storefront modules.
if (document.querySelector('[data-bs-toggle], [data-bs-dismiss], [data-bs-target]')) {
    import('bootstrap').then((bootstrap) => {
        window.bootstrap = bootstrap;
    });
}
