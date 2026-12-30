// Attributes of this application's own OPML export (see SettingsController::exportOpml)
const RSS_NAMESPACE = 'urn:digest-loom:opml:1';
const FEED_URL = /^https?:\/\/\S+$/i;

export const MAX_OPML_BYTES = 1024 * 1024;

/**
 * Feed editor rows from an OPML document. Folders and categories become tags, unless the file is
 * this application's export, whose own attributes restore tags, colour, hidden flag and picture origin.
 * URLs already in the editor or earlier in the file are skipped as duplicates, non-http(s) URLs as invalid.
 * @param {String} text OPML document
 * @param {String[]} existingUrls Feed URLs already in the editor
 * @returns {{opml: Boolean, rows: Object[], added: Number, duplicates: Number, invalid: Number}}
 */
export function parseOpml(text, existingUrls = []) {
    const doc = new DOMParser().parseFromString(text, 'application/xml');
    if (doc.documentElement.nodeName !== 'opml' || doc.getElementsByTagName('parsererror').length > 0) {
        return {opml: false, rows: [], added: 0, duplicates: 0, invalid: 0};
    }

    const seen = new Set(existingUrls.map(url => url.trim()));
    const result = {opml: true, rows: [], added: 0, duplicates: 0, invalid: 0};
    for (const outline of doc.querySelectorAll('outline[xmlUrl]')) {
        const url = outline.getAttribute('xmlUrl').trim();
        if (!FEED_URL.test(url)) {
            result.invalid++;
        } else if (seen.has(url)) {
            result.duplicates++;
        } else {
            seen.add(url);
            result.rows.push(rowFrom(outline, url));
            result.added++;
        }
    }

    return result;
}

/**
 * The import summary shown in the Feeds menu.
 */
export function importSummary({added, duplicates, invalid}) {
    const skipped = [];
    if (duplicates > 0) {
        skipped.push(`${duplicates} already in your list`);
    }
    if (invalid > 0) {
        skipped.push(`${invalid} invalid`);
    }

    return `Added ${added} ${added === 1 ? 'feed' : 'feeds'}.` + (skipped.length ? ` Skipped ${skipped.join(' and ')}.` : '');
}

function rowFrom(outline, url) {
    const ownTags = rssAttribute(outline, 'tags');
    const tags = cleanTags(ownTags !== null ? ownTags.split(',') : [...folderNames(outline), ...categoryTags(outline)]);
    const site = (outline.getAttribute('htmlUrl') || '').trim();

    return {
        title: outline.getAttribute('text')?.trim() || outline.getAttribute('title')?.trim() || hostOf(url),
        tags: (tags.length ? tags : ['imported']).join(', '),
        url,
        // Other readers' htmlUrl is the website, not a picture origin, so it is only taken from our own export
        site: ownTags !== null && FEED_URL.test(site) ? site : '',
        color: rssAttribute(outline, 'color') || '',
        hidden: rssAttribute(outline, 'hidden') === 'true',
    };
}

function rssAttribute(outline, name) {
    return outline.getAttributeNS(RSS_NAMESPACE, name) ?? outline.getAttribute('rss:' + name);
}

// Names of the enclosing folder outlines, outermost first
function folderNames(outline) {
    const names = [];
    for (let parent = outline.parentElement; parent?.nodeName === 'outline'; parent = parent.parentElement) {
        names.unshift(parent.getAttribute('text') || parent.getAttribute('title') || '');
    }
    return names;
}

// "/news,/tech/ai" gives news and ai: the last segment of each category path
function categoryTags(outline) {
    return (outline.getAttribute('category') || '').split(',')
        .map(path => path.split('/').filter(segment => segment.trim() !== '').pop() || '');
}

function cleanTags(tags) {
    const cleaned = tags.map(tag => tag.trim().replace(/#/g, '').replace(/\s+/g, '-')).filter(tag => tag !== '');
    return [...new Set(cleaned)];
}

function hostOf(url) {
    try {
        return new URL(url).host;
    } catch {
        return url;
    }
}
