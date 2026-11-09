export const WEEKDAYS = [
    {value: 1, label: 'Monday'},
    {value: 2, label: 'Tuesday'},
    {value: 3, label: 'Wednesday'},
    {value: 4, label: 'Thursday'},
    {value: 5, label: 'Friday'},
    {value: 6, label: 'Saturday'},
    {value: 7, label: 'Sunday'},
];

export const NO_TAGS_CHOSEN = 'Choose at least one tag, or all feeds on your home page.';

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
 * Editable copy of the digest settings. Without a saved time zone the browser's is suggested, if the server knows it.
 * @param {Object} digest The Digest menu's values from the server
 * @param {String} browserZone
 */
export function digestFormFrom(digest, browserZone) {
    return {
        enabled: digest.enabled,
        frequency: digest.frequency,
        weekday: digest.weekday,
        hour: digest.hour,
        timezone: digest.timezone || (digest.timezones.includes(browserZone) ? browserZone : 'UTC'),
        scope: digest.tags.length ? 'tags' : 'home',
        tags: [...digest.tags],
        aiSummary: digest.ai_summary && digest.ai_ready,
    };
}

/**
 * The request body of a save, or null with the reason when the form can't be saved yet.
 * @return {{body: Object|null, error: String}}
 */
export function digestPayload(form, digest) {
    if (form.scope === 'tags' && form.tags.length === 0) {
        return {body: null, error: NO_TAGS_CHOSEN};
    }

    return {
        body: {
            enabled: form.enabled,
            frequency: form.frequency,
            weekday: form.weekday,
            hour: form.hour,
            timezone: form.timezone,
            tags: form.scope === 'tags' ? digest.available_tags.filter(tag => form.tags.includes(tag)) : [],
            ai_summary: digest.ai_ready && form.aiSummary,
        },
        error: '',
    };
}
