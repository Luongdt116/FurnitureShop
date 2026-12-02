import './bootstrap';
import * as bootstrap from 'bootstrap';

window.bootstrap = bootstrap;

// Keep the chatbot bundle off admin and any page that does not render the widget.
if (document.querySelector('chat-widget')) {
    import('./chatbot');
}

import './modules/cart';
import './modules/checkout';
import './modules/account-auth';
import './modules/payment-countdown';
