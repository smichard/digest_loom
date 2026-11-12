import {describe, expect, it, vi} from 'vitest';
import {
    ACTIVATING, billingNote, CHECKOUT_FAILED, checkoutHref, currentPlanText, POLL_MAX_ATTEMPTS, pollUntil, PORTAL_FAILED, priceText, returnNotice, usageText,
} from '../../resources/js/plan.js';

const FREE = {current: 'free', label: 'Free', paid: false, subscription: null};
const PRO = {current: 'pro', label: 'Pro', paid: true, subscription: {status: 'active', interval: 'monthly', renews_on: '2027-02-28', ends_on: null, then_label: 'Starter'}};

describe('Plan menu texts', () => {
    it('shows usage against the limit', () => {
        expect(usageText(1, 2, 'feeds')).toBe('1 of 2 feeds');
        expect(usageText(12, 0, 'feeds')).toBe('12 feeds');
    });

    it('shows prices per interval', () => {
        expect(priceText('9.00 EUR', 'monthly')).toBe('9.00 EUR / month');
        expect(priceText('90.00 EUR', 'yearly')).toBe('90.00 EUR / year');
        expect(priceText(null, 'yearly')).toBe('Yearly');
    });

    it('notes how the price is billed', () => {
        expect(billingNote('monthly')).toBe('Billed monthly');
        expect(billingNote('yearly')).toBe('Billed annually');
    });

    it('carries the chosen interval to the checkout', () => {
        expect(checkoutHref('pro', 'monthly')).toBe('billing/checkout?plan=pro&interval=monthly');
        expect(checkoutHref('premium', 'yearly')).toBe('billing/checkout?plan=premium&interval=yearly');
    });

    it('names the free plan', () => {
        expect(currentPlanText(FREE)).toBe('Free');
    });

    it('shows the renewal date', () => {
        expect(currentPlanText(PRO)).toBe('Pro, renews on 2027-02-28');
    });

    it('shows the end of a cancelled subscription', () => {
        expect(currentPlanText({...PRO, subscription: {...PRO.subscription, renews_on: null, ends_on: '2027-01-31'}})).toBe("Pro until 31 Jan 2027, then Starter. Your subscription won't renew.");
    });

    it('names a complimentary plan as the one that follows', () => {
        expect(currentPlanText({...PRO, subscription: {...PRO.subscription, renews_on: null, ends_on: '2026-12-12', then_label: 'Pro'}})).toBe("Pro until 12 Dec 2026, then Pro. Your subscription won't renew.");
    });

    it('explains a failed payment', () => {
        expect(currentPlanText({...PRO, subscription: {...PRO.subscription, status: 'past_due'}})).toMatch(/^Pro, payment failed/);
    });
});

describe('returnNotice', () => {
    it('waits for the webhook after a paid checkout', () => {
        expect(returnNotice('?checkout=success', FREE)).toEqual({message: ACTIVATING, error: false, poll: true});
    });

    it('does not wait once the plan is active', () => {
        expect(returnNotice('?checkout=success', PRO).poll).toBe(false);
    });

    it('reports failures', () => {
        expect(returnNotice('?checkout=failed', FREE)).toEqual({message: CHECKOUT_FAILED, error: true, poll: false});
        expect(returnNotice('?portal=failed', PRO).message).toBe(PORTAL_FAILED);
        expect(returnNotice('', FREE).message).toBe('');
    });
});

describe('pollUntil', () => {
    it('reloads until done', async () => {
        let reloads = 0;
        const reload = vi.fn(async () => { reloads++; });
        const wait = vi.fn(async () => {});

        expect(await pollUntil(reload, () => reloads >= 3, wait)).toBe(true);
        expect(reload).toHaveBeenCalledTimes(3);
    });

    it('gives up after a bounded number of reloads', async () => {
        const reload = vi.fn(async () => {});

        expect(await pollUntil(reload, () => false, async () => {})).toBe(false);
        expect(reload).toHaveBeenCalledTimes(POLL_MAX_ATTEMPTS);
    });
});
