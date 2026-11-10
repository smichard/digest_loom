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

// Letters that don't decompose into a base letter and accents, as Str::ascii writes them
const ASCII = {ß: 'ss', æ: 'ae', ø: 'o', œ: 'oe', ł: 'l', đ: 'd', ð: 'd', þ: 'th', ı: 'i'};

/**
 * A newsletter name's handle, with the rules of NewsletterHandle::from: ASCII, lower-cased, every run of other
 * characters one underscore, at most 40 characters.
 * @param {String} name
 * @return {String}
 */
export function newsletterHandle(name) {
    const ascii = name.normalize('NFKD').toLowerCase().replace(/[\u0300-\u036f]/g, '').replace(/[ßæøœłđðþı]/g, (letter) => ASCII[letter]);
    const handle = ascii.replace(/[^a-z0-9]+/g, '_').replace(/^_+|_+$/g, '');
    return handle.slice(0, 40).replace(/_+$/, '');
}

/**
 * What the Newsletter menu shows for a name while it is typed: the handle, the sender address and the archive link.
 * The handle is null while it is too short to be saved.
 * @param {String} name
 * @param {{from_domain: String|null, from_address: String, archive_base: String}} addresses
 * @return {{handle: String|null, sender: String|null, archiveUrl: String|null}}
 */
export function newsletterAddresses(name, {from_domain, from_address, archive_base}) {
    const handle = newsletterHandle(name);
    if (handle.length < 3) {
        return {handle: null, sender: null, archiveUrl: null};
    }
    const address = from_domain ? `${handle}@${from_domain}` : from_address;
    return {handle, sender: `${name.trim()} <${address}>`, archiveUrl: archive_base + handle};
}

/**
 * What keeps the current edition from being sent, in the order the page names it. Empty when it can be sent.
 * @param {{named: Boolean, items: Array, recipients: Number, emailVerified: Boolean}} edition
 * @return {String[]}
 */
export function sendBlockers({named, items, recipients, emailVerified}) {
    const missing = [];
    if (!named) {
        missing.push('Choose a newsletter name first, in Settings → Newsletter.');
    }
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
    const source = template || {...defaults, name: ''};
    return {
        id: template ? template.id : null,
        name: source.name,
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
