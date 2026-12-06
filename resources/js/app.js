// Load interactive modules only on views that render their controls.
const hasBootstrapControls = document.querySelector('[data-bs-toggle], [data-bs-dismiss], [data-bs-target]');
if (hasBootstrapControls) {
    import('bootstrap').then((bootstrap) => {
        window.bootstrap = bootstrap;
    });
}

if (document.querySelector('chat-widget')) import('./chatbot');
if (document.querySelector('[data-cart-quantity-step], [data-confirm-remove]')) import('./modules/cart');
if (document.querySelector('[data-checkout-payment]')) import('./modules/checkout');
if (document.querySelector('[data-payment-countdown]')) import('./modules/payment-countdown');
