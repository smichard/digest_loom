import {describe, expect, it, vi} from 'vitest';
import {checkoutOptions, LOAD_FAILED, startCheckout} from '../../resources/js/billing.js';

const DATASET = {
    token: 'test_client_token',
    environment: 'sandbox',
    successUrl: 'https://rss.example.com/settings/plan?checkout=success',
    cancelUrl: 'https://rss.example.com/settings/plan',
};

function fakeDocument(dataset) {
    const status = {textContent: 'Opening the checkout…'};
    const element = dataset === null ? null : {dataset, querySelector: () => status};
    return {status, doc: {getElementById: id => (id === 'billing-checkout' ? element : null)}};
}

function fakePaddle() {
    return {Environment: {set: vi.fn()}, Initialize: vi.fn()};
}

describe('checkoutOptions', () => {
    it('passes the token and the success URL', () => {
        const {environment, initialize} = checkoutOptions(DATASET, () => {});

        expect(environment).toBe('sandbox');
        expect(initialize.token).toBe('test_client_token');
        expect(initialize.checkout).toEqual({settings: {successUrl: 'https://rss.example.com/settings/plan?checkout=success'}});
    });

    it('uses the default environment for production', () => {
        expect(checkoutOptions({...DATASET, environment: 'production'}, () => {}).environment).toBeNull();
    });

    it('goes back to the Plan menu when the checkout is closed', () => {
        const navigate = vi.fn();
        const {initialize} = checkoutOptions(DATASET, navigate);

        initialize.eventCallback({name: 'checkout.loaded'});
        expect(navigate).not.toHaveBeenCalled();
        initialize.eventCallback({name: 'checkout.closed'});
        expect(navigate).toHaveBeenCalledWith('https://rss.example.com/settings/plan');
    });
});

describe('startCheckout', () => {
    it('sets the sandbox environment before initialising', () => {
        const paddle = fakePaddle();
        const {doc} = fakeDocument(DATASET);

        expect(startCheckout(doc, paddle, () => {})).toBe(true);
        expect(paddle.Environment.set).toHaveBeenCalledWith('sandbox');
        expect(paddle.Initialize).toHaveBeenCalledTimes(1);
        expect(paddle.Environment.set.mock.invocationCallOrder[0]).toBeLessThan(paddle.Initialize.mock.invocationCallOrder[0]);
        expect(paddle.Initialize.mock.calls[0][0].token).toBe('test_client_token');
    });

    it('does not set an environment for production', () => {
        const paddle = fakePaddle();
        startCheckout(fakeDocument({...DATASET, environment: 'production'}).doc, paddle, () => {});

        expect(paddle.Environment.set).not.toHaveBeenCalled();
        expect(paddle.Initialize).toHaveBeenCalledTimes(1);
    });

    it('says so when Paddle.js did not load', () => {
        const {doc, status} = fakeDocument(DATASET);

        expect(startCheckout(doc, undefined, () => {})).toBe(false);
        expect(status.textContent).toBe(LOAD_FAILED);
    });

    it('does nothing on other pages', () => {
        expect(startCheckout(fakeDocument(null).doc, fakePaddle(), () => {})).toBe(false);
    });
});
