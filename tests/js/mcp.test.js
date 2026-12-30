import {describe, expect, test} from 'vitest';
import {claudeDesktopSnippet, maskedToken, planNote} from '../../resources/js/mcp.js';

describe('maskedToken', () => {
    test('keeps the prefix and the last four characters', () => {
        expect(maskedToken('aB3_')).toBe('mcp_dl_••••••••••••aB3_');
    });
});

describe('claudeDesktopSnippet', () => {
    test('uses the real URL and token', () => {
        const config = JSON.parse(claudeDesktopSnippet('https://rss.example/mcp', 'mcp_dl_secret'));
        const server = config.mcpServers['digest-loom'];

        expect(server.command).toBe('npx');
        expect(server.args).toEqual(['-y', 'mcp-remote', 'https://rss.example/mcp', '--header', 'Authorization:${AUTH_HEADER}']);
        expect(server.env).toEqual({AUTH_HEADER: 'Bearer mcp_dl_secret'});
    });

    test('shows a placeholder when the token is masked and allows plain http', () => {
        const server = JSON.parse(claudeDesktopSnippet('http://localhost:8081/mcp', null)).mcpServers['digest-loom'];

        expect(server.env.AUTH_HEADER).toBe('Bearer <your token>');
        expect(server.args).toContain('--allow-http');
    });
});

describe('planNote', () => {
    test('names what the plan leaves out', () => {
        expect(planNote({sharing: false, digest: false})).toContain('the share list tools and creating digests');
        expect(planNote({sharing: true, digest: false})).toContain('creating digests');
        expect(planNote({sharing: false, digest: true})).toContain('the share list tools');
    });

    test('is empty when the plan has both', () => {
        expect(planNote({sharing: true, digest: true})).toBeNull();
    });
});
