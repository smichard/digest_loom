import {describe, expect, test} from 'vitest';
import {moveItem} from '../../resources/js/sortable.js';

const items = ['a', 'b', 'c', 'd'];

describe('moveItem', () => {
    test.each([
        ['first to last', 0, 3, ['b', 'c', 'd', 'a']],
        ['last to first', 3, 0, ['d', 'a', 'b', 'c']],
        ['one down', 1, 2, ['a', 'c', 'b', 'd']],
        ['one up', 2, 1, ['a', 'c', 'b', 'd']],
        ['nowhere', 2, 2, ['a', 'b', 'c', 'd']],
        ['past the end', 1, 99, ['a', 'c', 'd', 'b']],
        ['before the start', 2, -5, ['c', 'a', 'b', 'd']],
    ])('%s', (name, from, to, expected) => {
        expect(moveItem(items, from, to)).toEqual(expected);
    });

    test('an index outside the list changes nothing', () => {
        expect(moveItem(items, 9, 0)).toEqual(items);
        expect(moveItem(items, -1, 0)).toEqual(items);
    });

    test('the list given is not changed', () => {
        moveItem(items, 0, 3);
        expect(items).toEqual(['a', 'b', 'c', 'd']);
    });
});
