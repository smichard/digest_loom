// Text for the MCP block of the AI menu: the masked token, the client snippets and the example prompts.

const SERVER_NAME = 'rss-reader';
const PLACEHOLDER = '<your token>';

/** The token as shown after the first visit: the prefix and the last four characters only. */
export function maskedToken(hint) {
    return `mcp_dl_${'•'.repeat(12)}${hint}`;
}

/** Claude Desktop reaches a remote server through mcp-remote, which takes the header from an environment variable. */
export function claudeDesktopSnippet(url, token) {
    const args = ['-y', 'mcp-remote', url, '--header', 'Authorization:${AUTH_HEADER}'];
    if (url.startsWith('http://')) {
        args.push('--allow-http');
    }
    return JSON.stringify({
        mcpServers: {[SERVER_NAME]: {command: 'npx', args, env: {AUTH_HEADER: `Bearer ${token || PLACEHOLDER}`}}},
    }, null, 2);
}

export function cursorSnippet(url, token) {
    return JSON.stringify({
        mcpServers: {[SERVER_NAME]: {url, headers: {Authorization: `Bearer ${token || PLACEHOLDER}`}}},
    }, null, 2);
}

export const EXAMPLE_PROMPTS = [
    'What is new in my feeds today?',
    'Show me what I missed on Friday, only the posts about AI.',
    'Search my feeds for posts from last week that mention Kubernetes.',
    'Star the three most interesting posts from yesterday.',
    'Add my starred posts from this week to the share list.',
];

/** The note about what the user's plan leaves out, or null when nothing is missing. */
export function planNote(plan) {
    const missing = [];
    if (!plan.sharing) {
        missing.push('the share list tools');
    }
    if (!plan.digest) {
        missing.push('creating digests');
    }
    return missing.length ? `Your plan does not include ${missing.join(' and ')}. The assistant is told which plan they need.` : null;
}
