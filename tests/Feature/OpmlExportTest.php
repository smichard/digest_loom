<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use SimpleXMLElement;
use Tests\TestCase;

final class OpmlExportTest extends TestCase
{
    use RefreshDatabase;

    // Imported by tests/js/opml.test.js, so the round trip is tested against a real export
    protected const string ROUND_TRIP_FIXTURE = 'tests/js/fixtures/opml/round-trip.opml';

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = $this->actingAsUser();
    }

    protected function row(array $overrides = []): array
    {
        return array_merge([
            'title' => 'Tech News',
            'tags' => 'tech',
            'url' => 'https://example.com/feed.xml',
            'site' => '',
            'color' => '',
            'hidden' => false,
        ], $overrides);
    }

    protected function saveRows(array $rows): void
    {
        $this->putJson('/settings/feeds', ['rows' => $rows])->assertNoContent();
    }

    protected function export(): SimpleXMLElement
    {
        $response = $this->get('/settings/feeds/opml')->assertOk();

        return new SimpleXMLElement($response->getContent());
    }

    /**
     * The feed outlines in document order.
     * @return SimpleXMLElement[]
     */
    protected function feedOutlines(SimpleXMLElement $opml): array
    {
        return $opml->xpath('//outline[@xmlUrl]');
    }

    protected function rssAttribute(SimpleXMLElement $outline, string $name): ?string
    {
        $value = $outline->attributes('urn:digest-loom:opml:1')[$name] ?? null;

        return $value === null ? null : (string) $value;
    }

    public function test_download(): void
    {
        Carbon::setTestNow('2026-11-09 10:00:00');
        $this->saveRows([
            $this->row(['title' => 'One', 'url' => 'https://example.com/1.xml']),
            $this->row(['title' => 'Two', 'url' => 'https://example.com/2.xml', 'tags' => 'news']),
            $this->row(['title' => 'Three', 'url' => 'https://example.com/3.xml']),
        ]);

        $response = $this->get('/settings/feeds/opml')->assertOk()
            ->assertHeader('Content-Type', 'text/x-opml; charset=UTF-8')
            ->assertHeader('Content-Disposition', 'attachment; filename="rss-feeds-2026-11-09.opml"');

        $opml = new SimpleXMLElement($response->getContent());
        $this->assertEquals('2.0', (string) $opml['version']);
        $this->assertEquals(['One', 'Two', 'Three'], array_map(fn ($outline) => (string) $outline['text'], $this->feedOutlines($opml)));
        // Consecutive feeds with the same first tag share a folder, so a tag can appear as several folders
        $this->assertEquals(['tech', 'news', 'tech'], array_map(fn ($folder) => (string) $folder['text'], $opml->xpath('/opml/body/outline')));
    }

    public function test_saved_order_is_kept_in_one_folder(): void
    {
        $this->saveRows([
            $this->row(['title' => 'B', 'url' => 'https://example.com/b.xml']),
            $this->row(['title' => 'A', 'url' => 'https://example.com/a.xml']),
            $this->row(['title' => 'C', 'url' => 'https://example.com/c.xml']),
        ]);

        $this->assertEquals(['B', 'A', 'C'], array_map(fn ($outline) => (string) $outline['text'], $this->feedOutlines($this->export())));
    }

    public function test_unsaved_rows_are_not_exported(): void
    {
        $this->saveRows([$this->row()]);

        // Unsaved editor rows never reach the server, so the export can only contain the saved list
        $this->assertCount(1, $this->feedOutlines($this->export()));
    }

    public function test_only_own_feeds(): void
    {
        $this->saveRows([$this->row(['title' => 'Mine', 'url' => 'https://example.com/mine.xml'])]);
        $other = $this->actingAsUser();
        $this->saveRows([$this->row(['title' => 'Theirs', 'url' => 'https://example.com/theirs.xml'])]);

        $this->actingAs($this->user);
        $outlines = $this->feedOutlines($this->export());

        $this->assertCount(1, $outlines);
        $this->assertEquals('https://example.com/mine.xml', (string) $outlines[0]['xmlUrl']);
        $this->assertNotEquals($this->user->id, $other->id);
    }

    public function test_folder_by_first_tag(): void
    {
        $this->saveRows([$this->row(['title' => 'Example', 'tags' => 'news, tech', 'site' => 'https://example.com'])]);

        $opml = $this->export();
        $folder = $opml->body->outline[0];
        $feed = $folder->outline[0];

        $this->assertEquals('news', (string) $folder['text']);
        $this->assertNull($folder['xmlUrl']);
        $this->assertEquals('rss', (string) $feed['type']);
        $this->assertEquals('Example', (string) $feed['title']);
        $this->assertEquals('https://example.com/feed.xml', (string) $feed['xmlUrl']);
        $this->assertEquals('https://example.com', (string) $feed['htmlUrl']);
        $this->assertEquals('/news,/tech', (string) $feed['category']);
        $this->assertEquals('news,tech', $this->rssAttribute($feed, 'tags'));
    }

    public function test_colour_and_hidden_flag(): void
    {
        $this->saveRows([
            $this->row(['title' => 'Hidden', 'url' => 'https://example.com/h.xml', 'color' => '#0078b9', 'hidden' => true]),
            $this->row(['title' => 'Plain', 'url' => 'https://example.com/p.xml']),
        ]);

        [$hidden, $plain] = $this->feedOutlines($this->export());

        $this->assertEquals('#0078b9', $this->rssAttribute($hidden, 'color'));
        $this->assertEquals('true', $this->rssAttribute($hidden, 'hidden'));
        $this->assertNull($this->rssAttribute($plain, 'color'));
        $this->assertNull($this->rssAttribute($plain, 'hidden'));
        $this->assertNull($plain['htmlUrl']);
    }

    public function test_special_characters_are_escaped(): void
    {
        $this->saveRows([$this->row([
            'title' => 'Tom & Jerry <"News">',
            'url' => 'https://example.com/feed.xml?a=1&b="2"',
            'site' => "https://example.com/?x=<y>&z='q'",
        ])]);

        $feed = $this->feedOutlines($this->export())[0];

        $this->assertEquals('Tom & Jerry <"News">', (string) $feed['text']);
        $this->assertEquals('https://example.com/feed.xml?a=1&b="2"', (string) $feed['xmlUrl']);
        $this->assertEquals("https://example.com/?x=<y>&z='q'", (string) $feed['htmlUrl']);
    }

    public function test_export_needs_a_session(): void
    {
        auth()->logout();

        $this->get('/settings/feeds/opml')->assertRedirect('/login');
    }

    /**
     * The export the JavaScript round-trip test imports. Run with UPDATE_OPML_FIXTURE=1 after changing the export.
     */
    public function test_round_trip_fixture_matches_the_export(): void
    {
        Carbon::setTestNow('2026-11-09 10:00:00');
        $this->saveRows([
            $this->row(['title' => 'Tech & Science', 'tags' => 'tech, science', 'url' => 'https://example.com/tech.xml', 'site' => 'https://example.com']),
            $this->row(['title' => 'Daily News', 'tags' => 'news', 'url' => 'https://news.example.org/rss', 'color' => '#0078b9']),
            $this->row(['title' => 'Quiet Blog', 'tags' => 'tech', 'url' => 'https://blog.example.net/feed', 'hidden' => true]),
            $this->row(['title' => 'Podcasts', 'tags' => 'audio, news', 'url' => 'https://pod.example.com/feed.xml', 'site' => 'https://pod.example.com', 'color' => 'rebeccapurple']),
        ]);

        $content = $this->get('/settings/feeds/opml')->assertOk()->getContent();
        if (getenv('UPDATE_OPML_FIXTURE')) {
            file_put_contents(base_path(self::ROUND_TRIP_FIXTURE), $content);
        }

        $this->assertStringEqualsFile(base_path(self::ROUND_TRIP_FIXTURE), $content);
    }
}
