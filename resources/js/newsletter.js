/**
 * The share list's newsletter button for a post's newsletter state, or null when the installation has no newsletters.
 * @param {{state: String|null, edition: Number|null}|null} newsletter
 * @return {{label: String, disabled: Boolean}|null}
 */
export function newsletterButton(newsletter) {
    if (!newsletter) {
        return null;
    }
    if (newsletter.state === 'sent') {
        return {label: `Sent in edition ${newsletter.edition}`, disabled: true};
    }
    if (newsletter.state === 'current') {
        return {label: 'In newsletter', disabled: true};
    }
    return {label: 'Add to newsletter', disabled: false};
}

/**
 * What keeps the current edition from being sent, in the order the page names it. Empty when it can be sent.
 * @param {{items: Array, recipients: Number, emailVerified: Boolean}} edition
 * @return {String[]}
 */
export function sendBlockers({items, recipients, emailVerified}) {
    const missing = [];
    if (items.length === 0) {
        missing.push('Add at least one link from the share list.');
    }
    if (recipients === 0) {
        missing.push('Add a recipient who confirmed their subscription.');
    }
    if (!emailVerified) {
        missing.push('Add and confirm an email address in Account, replies go there.');
    }
    return missing;
}

/** "Send edition 3 to 1 recipient?" */
export function sendQuestion(number, recipients) {
    return `Send edition ${number} to ${recipients} ${recipients === 1 ? 'recipient' : 'recipients'}?`;
}

/**
 * The free text's undo state: the text before the last enhancement, kept until the text is edited again.
 */
export function createUndo() {
    let previous = null;
    return {
        /** Remember the text an enhancement replaced. */
        enhanced(before) {
            previous = before;
        },
        /** Any edit by the user ends the undo. */
        edited() {
            previous = null;
        },
        available() {
            return previous !== null;
        },
        /** The text to restore, after which undo is gone. */
        take() {
            const text = previous;
            previous = null;
            return text;
        },
    };
}

export const RECIPIENT_STATUS = {pending: 'Pending', confirmed: 'Confirmed', unsubscribed: 'Unsubscribed'};

/**
 * Editable copy of a template, or of the built-in values for a new one.
 * @param {Object|null} template
 * @param {Object} defaults The built-in Default template
 */
export function templateFormFrom(template, defaults) {
    const source = template || {...defaults, name: '', title: defaults.title};
    return {
        id: template ? template.id : null,
        name: source.name,
        title: source.title,
        header: source.header,
        footer: source.footer,
        accent_color: source.accent_color,
        layout: source.layout,
    };
}

/**
 * The added addresses' results grouped for the page: one line per address, the invited ones first.
 * @param {Array<{email: String, result: String, message: String}>} results
 */
export function sortedResults(results) {
    return [...results].sort((a, b) => (a.result === 'invited' ? 0 : 1) - (b.result === 'invited' ? 0 : 1));
}
