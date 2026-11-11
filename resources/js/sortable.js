/**
 * A new array with the item at `from` moved to `to`. Indexes outside the list are clamped,
 * so a move past either end lands on the last or first place.
 * @param {Array} items
 * @param {number} from
 * @param {number} to
 */
export function moveItem(items, from, to) {
    const next = [...items];
    if (!Number.isInteger(from) || from < 0 || from >= next.length) {
        return next;
    }
    const target = Math.max(0, Math.min(to, next.length - 1));
    const [item] = next.splice(from, 1);
    next.splice(target, 0, item);

    return next;
}
