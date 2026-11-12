export const WEEKDAYS = [
    {value: 1, label: 'Monday'},
    {value: 2, label: 'Tuesday'},
    {value: 3, label: 'Wednesday'},
    {value: 4, label: 'Thursday'},
    {value: 5, label: 'Friday'},
    {value: 6, label: 'Saturday'},
    {value: 7, label: 'Sunday'},
];

let nextRowKey = 1;

/** "07:00" for 7. */
export function hourLabel(hour) {
    return `${String(hour).padStart(2, '0')}:00`;
}

/** The browser's IANA time zone, or '' when it can't tell. */
export function browserTimeZone() {
    try {
        return Intl.DateTimeFormat().resolvedOptions().timeZone || '';
    } catch {
        return '';
    }
}

/**
 * Editable rows of the digest table, one per saved digest. The summary stays off while the AI provider is not set up.
 * @param {Object} digest The Digest menu's values from the server
 */
export function digestRowsFrom(digest) {
    return digest.digests.map(saved => ({
        key: nextRowKey++,
        id: saved.id,
        name: saved.name,
        frequency: saved.frequency,
        weekday: saved.weekday,
        hour: saved.hour,
        tags: [...saved.tags],
        aiSummary: saved.ai_summary && digest.ai_ready,
        enabled: saved.enabled,
    }));
}

/** A new row: daily at 07:00, all feeds on the home page, no summary, on. It has no id until it is saved. */
export function newDigestRow() {
    return {key: nextRowKey++, id: null, name: '', frequency: 'daily', weekday: 1, hour: 7, tags: [], aiSummary: false, enabled: true};
}

/** Whether another row may be added: the server allows at most `max` digests. */
export function canAddDigest(rows, max) {
    return rows.length < max;
}

/**
 * The request body of a save: every row, with the tags in the order of the user's feeds and only tags they still have.
 * @param {Object[]} rows
 * @param {Object} digest The Digest menu's values from the server
 */
export function digestPayload(rows, digest) {
    return {
        digests: rows.map(row => ({
            id: row.id,
            name: row.name.trim(),
            frequency: row.frequency,
            weekday: row.weekday,
            hour: row.hour,
            tags: digest.available_tags.filter(tag => row.tags.includes(tag)),
            ai_summary: digest.ai_ready && row.aiSummary,
            enabled: row.enabled,
        })),
    };
}

/**
 * Sort the first message of each field of a 422 response into the table: per row and field, plus the message about
 * the table itself (more than ten rows).
 * @param {{errors?: Object<string, string[]>}|null} data
 * @return {{rows: Object<number, Object<string, string>>, table: string}}
 */
export function digestErrors(data) {
    const result = {rows: {}, table: ''};
    for (const [key, messages] of Object.entries(data?.errors || {})) {
        const match = /^digests\.(\d+)\.([^.]+)/.exec(key);
        if (match) {
            result.rows[match[1]] ??= {};
            result.rows[match[1]][match[2]] ??= messages[0];
        } else if (key === 'digests') {
            result.table = messages[0];
        }
    }
    return result;
}

/** The tags of a row with `tag` switched on or off, in the order of the available tags. */
export function toggleTag(tags, tag, available) {
    const chosen = tags.includes(tag) ? tags.filter(other => other !== tag) : [...tags, tag];
    return available.filter(option => chosen.includes(option));
}

/** A row's chips: the chosen tags that are still tags of the user's feeds, in the order of those. */
export function chosenTags(tags, available) {
    return available.filter(tag => tags.includes(tag));
}

/**
 * Where the tag list floats: on the left edge of its button, just below it, flipped above the button when there is
 * less room below than the list needs, and never taller than the viewport.
 * @param {{left: number, top: number, bottom: number, width: number}} rect The button's bounding rect
 * @param {number} height The height the list needs (its content height)
 * @param {{width: number, height: number}} viewport The inner size of the window
 * @param {number} [gap] The space between button and list and between list and viewport edge
 * @return {{left: number, top: number, maxHeight: number, above: boolean}}
 */
export function dropdownPlacement(rect, height, viewport, gap = 8) {
    const roomBelow = viewport.height - rect.bottom - gap;
    const roomAbove = rect.top - gap;
    const above = roomBelow < height && roomAbove > roomBelow;
    const maxHeight = Math.max(0, above ? roomAbove : roomBelow);

    return {
        left: Math.max(gap, Math.min(rect.left, viewport.width - gap - rect.width)),
        top: above ? Math.max(gap, rect.top - gap - Math.min(height, maxHeight)) : rect.bottom + gap,
        maxHeight,
        above,
    };
}

/**
 * What a key does in the tag selector: Escape closes the open list (and the browser's Space on a focused checkbox
 * toggles it). Returns the action name or null for keys left to the browser.
 */
export function tagSelectKeyAction(key, open) {
    return key === 'Escape' && open ? 'close' : null;
}
