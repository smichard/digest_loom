/**
 * The checkout page's script: initialises Paddle.js, which opens the checkout of the transaction in ?_ptxn= by itself.
 * Its settings come from data- attributes of #billing-checkout, so the page needs no inline script.
 */

export const LOAD_FAILED = 'The checkout could not be loaded. Reload the page or try again later.';

/**
 * Paddle.js's arguments from the page's data- attributes.
 * @param {DOMStringMap|Object} dataset
 * @param {Function} navigate Called with a URL when the customer closes the checkout
 */
export function checkoutOptions(dataset, navigate) {
    return {
        environment: dataset.environment === 'sandbox' ? 'sandbox' : null,
        initialize: {
            token: dataset.token,
            checkout: {settings: {successUrl: dataset.successUrl}},
            // Closing the checkout without paying goes back to the Plan menu
            eventCallback(event) {
                if (event?.name === 'checkout.closed') {
                    navigate(dataset.cancelUrl);
                }
            },
        },
    };
}

/**
 * Initialise Paddle.js for the page. Returns whether it could; without Paddle.js (blocked or offline) the page says so.
 */
export function startCheckout(doc, paddle, navigate) {
    const element = doc.getElementById('billing-checkout');
    if (!element) {
        return false;
    }
    if (!paddle) {
        const status = element.querySelector('[data-status]');
        if (status) {
            status.textContent = LOAD_FAILED;
        }
        return false;
    }

    const {environment, initialize} = checkoutOptions(element.dataset, navigate);
    if (environment) {
        paddle.Environment.set(environment);
    }
    paddle.Initialize(initialize);
    return true;
}

if (typeof window !== 'undefined' && typeof document !== 'undefined') {
    startCheckout(document, window.Paddle, url => window.location.assign(url));
}
