/**
 * Texts and polling of the Plan menu.
 */

export const POLL_INTERVAL_MS = 3000;
export const POLL_MAX_ATTEMPTS = 20;

export const CHECKOUT_FAILED = 'The checkout could not be opened. Try again in a moment.';
export const PORTAL_FAILED = 'The customer portal could not be opened. Try again in a moment.';
export const ACTIVATING = 'Payment received, activating…';
export const STILL_ACTIVATING = 'Your payment is still being confirmed. Reload this page in a few minutes.';

/** "1 of 2 feeds", or "12 feeds" without a limit. */
export function usageText(used, limit, noun) {
    return limit > 0 ? `${used} of ${limit} ${noun}` : `${used} ${noun}`;
}

/** "9.00 EUR / month", or the interval alone when Paddle's amount isn't known. */
export function priceText(price, interval) {
    const unit = interval === 'yearly' ? 'year' : 'month';
    return price ? `${price} / ${unit}` : (interval === 'yearly' ? 'Yearly' : 'Monthly');
}

/** "Billed monthly" or "Billed annually", under the price of the chosen interval. */
export function billingNote(interval) {
    return interval === 'yearly' ? 'Billed annually' : 'Billed monthly';
}

/** The checkout link for a plan and the interval chosen with the toggle. */
export function checkoutHref(planKey, interval) {
    return `billing/checkout?plan=${planKey}&interval=${interval}`;
}

const MONTHS = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];

/** "2026-12-12" as "12 Dec 2026". */
function longDate(day) {
    const [year, month, date] = day.split('-').map(Number);
    return `${date} ${MONTHS[month - 1]} ${year}`;
}

/**
 * The current plan in one line: "Free", "Pro until 31 Jan 2027, then Starter. Your subscription won't renew.",
 * "Pro, renews on 2027-02-28", or the past-due note.
 * @param {Object} plan The Plan menu's values from the server
 */
export function currentPlanText(plan) {
    const subscription = plan.subscription;
    if (!plan.paid || !subscription) {
        return plan.label;
    }
    if (subscription.ends_on) {
        return `${plan.label} until ${longDate(subscription.ends_on)}, then ${subscription.then_label}. Your subscription won't renew.`;
    }
    if (subscription.status === 'past_due') {
        return `${plan.label}, payment failed. Paddle retries it; update your payment details in Manage subscription.`;
    }
    return subscription.renews_on ? `${plan.label}, renews on ${subscription.renews_on}` : plan.label;
}

/**
 * The note the menu shows after coming back from Paddle, from the page's query string.
 * Returns {message, error, poll}: poll while a paid checkout waits for its webhook.
 */
export function returnNotice(search, plan) {
    const params = new URLSearchParams(search);
    if (params.get('checkout') === 'success' && !plan.paid) {
        return {message: ACTIVATING, error: false, poll: true};
    }
    if (params.get('checkout') === 'failed') {
        return {message: CHECKOUT_FAILED, error: true, poll: false};
    }
    if (params.get('portal') === 'failed') {
        return {message: PORTAL_FAILED, error: true, poll: false};
    }
    return {message: '', error: false, poll: false};
}

/**
 * Reload the plan every few seconds until done() says so, at most POLL_MAX_ATTEMPTS times.
 * Resolves to whether done() became true.
 * @param {Function} reload Resolves once the plan was loaded again
 * @param {Function} done
 * @param {Function} wait (ms) => Promise
 */
export async function pollUntil(reload, done, wait = ms => new Promise(resolve => setTimeout(resolve, ms))) {
    for (let attempt = 0; attempt < POLL_MAX_ATTEMPTS; attempt++) {
        if (done()) {
            return true;
        }
        await wait(POLL_INTERVAL_MS);
        await reload();
    }
    return done();
}
