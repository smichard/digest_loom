import {afterEach, beforeEach, describe, expect, test, vi} from 'vitest';
import {createNotice} from '../../resources/js/notice.js';

describe('notice', () => {
    beforeEach(() => vi.useFakeTimers());
    afterEach(() => vi.useRealTimers());

    test('a message clears itself after the given time', () => {
        const notice = createNotice({milliseconds: 1000});
        notice.show('Too many requests');
        expect(notice.state.message).toBe('Too many requests');

        vi.advanceTimersByTime(999);
        expect(notice.state.message).toBe('Too many requests');
        vi.advanceTimersByTime(1);
        expect(notice.state.message).toBe('');
    });

    test('a new message replaces the old one and starts the time again', () => {
        const notice = createNotice({milliseconds: 1000});
        notice.show('First');
        vi.advanceTimersByTime(800);
        notice.show('Second');
        vi.advanceTimersByTime(800);
        expect(notice.state.message).toBe('Second');
        vi.advanceTimersByTime(200);
        expect(notice.state.message).toBe('');
    });

    test('clear removes the message at once', () => {
        const notice = createNotice();
        notice.show('Gone soon');
        notice.clear();
        expect(notice.state.message).toBe('');
    });
});
