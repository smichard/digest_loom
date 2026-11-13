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
 * A newsletter name as a path segment, with the rules of Newsletter::urlName: ASCII, lower-cased, every run of other
 * characters one hyphen, or "newsletter" when nothing is left.
 * @param {String} name
 * @return {String}
 */
export function newsletterUrlName(name) {
    const ascii = name.normalize('NFKD').toLowerCase().replace(/[\u0300-\u036f]/g, '').replace(/[ßæøœłđðþı]/g, (letter) => ASCII[letter]);
    return ascii.replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '') || 'newsletter';
}

/**
 * What the Newsletter menu shows for a name while it is typed: the sender address and the archive link, both from the
 * newsletter's ID. Both are null before the first save, when there is no ID yet.
 * @param {String} name
 * @param {String|null} publicId
 * @param {{from_domain: String|null, from_address: String, archive_base: String}} addresses
 * @return {{sender: String|null, archiveUrl: String|null}}
 */
export function newsletterAddresses(name, publicId, {from_domain, from_address, archive_base}) {
    if (!publicId) {
        return {sender: null, archiveUrl: null};
    }
    const address = from_domain ? `${publicId}@${from_domain}` : from_address;
    return {sender: `${name.trim()} <${address}>`, archiveUrl: `${archive_base}${publicId}/${newsletterUrlName(name)}`};
}

export const MAX_DESCRIPTION = 1000;

/**
 * The description's live counter: "12 / 1000", flagged when over the limit. Text saved before the limit was lowered
 * may be longer and still saves while unchanged.
 * @param {String} text
 * @return {{label: String, over: Boolean}}
 */
export function descriptionCounter(text) {
    const length = [...text].length;
    return {label: `${length} / ${MAX_DESCRIPTION}`, over: length > MAX_DESCRIPTION};
}

/**
 * Put text on the clipboard. Resolves to false where the browser has no clipboard access or refuses it.
 * @param {String} text
 * @param {{writeText: Function}|undefined} clipboard
 * @return {Promise<Boolean>}
 */
export async function copyText(text, clipboard = globalThis.navigator?.clipboard) {
    try {
        await clipboard.writeText(text);
        return true;
    } catch {
        return false;
    }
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

/**
 * Where a recipient came from, for the owner's list: empty for an address the owner added, otherwise "Signed up on the
 * public page" or "Signed up on edition 3".
 * @param {{source: String, consent_source: String|null}} recipient
 * @return {String}
 */
export function recipientOrigin({source, consent_source}) {
    if (source !== 'signup') {
        return '';
    }
    const edition = /^edition_(\d+)$/.exec(consent_source || '');
    return edition ? `Signed up on edition ${edition[1]}` : 'Signed up on the public page';
}

export const RECIPIENT_STATUS = {pending: 'Pending', confirmed: 'Confirmed', unsubscribed: 'Unsubscribed'};

/** The three predefined templates, which differ only in how links are shown */
export const DESIGN_TEMPLATES = [
    {key: 'list', name: 'List'},
    {key: 'cards', name: 'Cards'},
    {key: 'grid', name: 'Two-column cards'},
];

/** The design's blocks and their names; Links can't be switched off */
export const DESIGN_BLOCKS = {
    header_image: 'Header image',
    title: 'Title',
    body: 'Body text',
    links: 'Links',
    closing: 'Closing text',
    footer: 'Footer',
};

/**
 * Editable copy of the saved design.
 * @param {{template: String, blocks: String[], tagline: String, closing: String, footer: String, accent: String}} design
 */
export function designFormFrom(design) {
    return {
        template: design.template,
        blocks: [...design.blocks],
        tagline: design.tagline,
        closing: design.closing,
        footer: design.footer,
        accent: design.accent,
    };
}

/**
 * The enabled blocks as rows of the sortable list, the key as identity and the name for labels.
 * @param {String[]} blocks
 */
export function blockRows(blocks) {
    return blocks.map(key => ({url: key, title: DESIGN_BLOCKS[key]}));
}

/**
 * The block list after switching a block on, which puts it last, or off. Links stay on.
 * @param {String[]} blocks
 * @param {String} key
 * @param {Boolean} on
 */
export function switchBlock(blocks, key, on) {
    if (on) {
        return blocks.includes(key) ? blocks : [...blocks, key];
    }
    return key === 'links' ? blocks : blocks.filter(block => block !== key);
}

/**
 * The blocks that are off, in their usual order.
 * @param {String[]} blocks
 */
export function offBlocks(blocks) {
    return Object.keys(DESIGN_BLOCKS).filter(key => !blocks.includes(key));
}

/**
 * The added addresses' results grouped for the page: one line per address, the invited ones first.
 * @param {Array<{email: String, result: String, message: String}>} results
 */
export function sortedResults(results) {
    return [...results].sort((a, b) => (a.result === 'invited' ? 0 : 1) - (b.result === 'invited' ? 0 : 1));
}
