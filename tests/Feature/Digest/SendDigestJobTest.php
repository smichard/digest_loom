<?php

namespace Tests\Feature\Digest;

use App\Config\AppSettings;
use App\Jobs\SendDigestJob;
use App\Mail\DigestMail;
use App\Limits\Quota;
use App\Models\Digest;
use App\Models\DigestDelivery;
use App\Models\Feed;
use App\Models\Post;
use App\Models\ShareText;
use App\Models\User;
use App\Models\UserFeed;
use App\Share\Network;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use RuntimeException;
use Tests\TestCase;

final class SendDigestJobTest extends TestCase
{
    use RefreshDatabase;

    /** The due time of the digests in these tests: 07:00 in Berlin */
    protected const string DUE = '2026-11-09 06:00';

    protected User $user;

    protected Digest $digest;

    protected function setUp(): void
    {
        parent::setUp();
        config(['digest.enabled' => true, 'mail.configured' => true, 'app.url' => 'https://digest.example', 'app.name' => 'DigestLoom']);
        Mail::fake();
        Carbon::setTestNow(Carbon::parse('2026-11-01 12:00', 'UTC'));
        $this->user = User::factory()->create(['email' => 'dana@example.org', 'email_verified_at' => now()]);
        (new AppSettings($this->user))->save(['timezone' => 'Europe/Berlin']);
        $this->digest = $this->user->digests()->create(['name' => 'Morning', 'frequency' => 'daily', 'hour' => 7, 'tags' => [], 'enabled' => true]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    /**
     * Change the digest, and save settings (the AI provider, for example) of the user.
     * @param array<string, mixed> $digest
     * @param array<string, string|null> $settings
     */
    protected function configure(array $digest = [], array $settings = []): void
    {
        $this->digest->update($digest);
        (new AppSettings($this->user))->save($settings);
    }

    protected function follow(array $tags = ['news'], bool $hidden = false, string $name = 'Tech News'): Feed
    {
        $feed = Feed::factory()->create(['last_accessed_at' => 1000]);
        UserFeed::factory()->for($this->user)->for($feed)->create(['tags' => $tags, 'hidden' => $hidden, 'name' => $name]);

        return $feed;
    }

    /**
     * A post first stored the given number of minutes before the due time.
     */
    protected function newPost(Feed $feed, int $minutesBefore, array $attributes = []): Post
    {
        $createdAt = Carbon::parse(self::DUE, 'UTC')->subMinutes($minutesBefore);

        return Post::factory()->create([
            'feed_id' => $feed->id,
            'created_at' => $createdAt,
            'published_at' => $createdAt->unix(),
            ...$attributes,
        ]);
    }

    protected function delivery(string $periodStart = self::DUE, string $status = DigestDelivery::PENDING): DigestDelivery
    {
        return $this->digest->deliveries()->create(['user_id' => $this->user->id, 'period_start' => Carbon::parse($periodStart, 'UTC'), 'status' => $status]);
    }

    protected function runJob(DigestDelivery $delivery): void
    {
        Carbon::setTestNow($delivery->period_start->copy()->addMinutes(2));
        app()->call([new SendDigestJob($delivery->id), 'handle']);
    }

    protected function sentMail(): DigestMail
    {
        $mails = Mail::sent(DigestMail::class);
        $this->assertCount(1, $mails);

        return $mails->first();
    }

    /**
     * @return string[]
     */
    protected function titles(DigestMail $mail): array
    {
        return array_column($mail->items, 'title');
    }

    public function test_sends_the_new_posts_newest_first_and_marks_the_delivery_sent(): void
    {
        $feed = $this->follow();
        $this->newPost($feed, 120, ['title' => 'Older', 'url' => 'https://example.com/older', 'description' => 'About the older one']);
        $this->newPost($feed, 30, ['title' => 'Newer', 'url' => 'https://example.com/newer']);
        $delivery = $this->delivery();

        $this->runJob($delivery);

        $mail = $this->sentMail();
        $this->assertTrue($mail->hasTo('dana@example.org'));
        $this->assertSame('daily', $mail->frequency);
        $this->assertSame(['Newer', 'Older'], $this->titles($mail));
        $this->assertSame(['title' => 'Older', 'url' => 'https://example.com/older', 'feed' => 'Tech News', 'date' => 'Mon 9 Nov, 05:00', 'description' => 'About the older one', 'links' => []], $mail->items[1]);
        $this->assertSame(0, $mail->more);
        $this->assertStringNotContainsString('Links:', $mail->render());

        $delivery->refresh();
        $this->assertSame(DigestDelivery::SENT, $delivery->status);
        $this->assertSame(2, $delivery->item_count);
        $this->assertFalse($delivery->summary_included);
        $this->assertEquals(Carbon::parse('2026-11-09 06:02', 'UTC'), $delivery->sent_at);
    }

    public function test_scope_by_tag(): void
    {
        $this->configure(['tags' => ['news']]);
        $this->newPost($this->follow(['news']), 10, ['title' => 'From news']);
        $this->newPost($this->follow(['tech']), 10, ['title' => 'From tech']);
        // A hidden feed with the tag is on the tag page, so it is in the digest too
        $this->newPost($this->follow(['world', 'news'], hidden: true), 10, ['title' => 'From hidden news']);

        $this->runJob($this->delivery());

        $this->assertEqualsCanonicalizing(['From news', 'From hidden news'], $this->titles($this->sentMail()));
    }

    public function test_several_tags_list_each_feed_once(): void
    {
        $this->configure(['tags' => ['news', 'tech']]);
        $this->newPost($this->follow(['news', 'tech']), 10, ['title' => 'In both']);
        $this->newPost($this->follow(['tech']), 10, ['title' => 'Only tech']);
        $this->newPost($this->follow(['other']), 10, ['title' => 'Other']);

        $this->runJob($this->delivery());

        $this->assertEqualsCanonicalizing(['In both', 'Only tech'], $this->titles($this->sentMail()));
    }

    public function test_hidden_feeds_are_not_in_the_home_scope(): void
    {
        $this->newPost($this->follow(['news']), 10, ['title' => 'Visible']);
        $this->newPost($this->follow(['news'], hidden: true), 10, ['title' => 'Hidden']);

        $this->runJob($this->delivery());

        $this->assertSame(['Visible'], $this->titles($this->sentMail()));
    }

    public function test_other_users_feeds_are_not_included(): void
    {
        $this->newPost($this->follow(), 10, ['title' => 'Mine']);
        $theirs = Feed::factory()->create();
        UserFeed::factory()->for(User::factory()->create())->for($theirs)->create();
        $this->newPost($theirs, 10, ['title' => 'Theirs']);

        $this->runJob($this->delivery());

        $this->assertSame(['Mine'], $this->titles($this->sentMail()));
    }

    public function test_more_than_30_posts(): void
    {
        $feed = $this->follow();
        foreach (range(1, 45) as $i) {
            $this->newPost($feed, $i, ['title' => "Post number {$i} of the day", 'url' => "https://example.com/{$i}"]);
        }

        $this->runJob($this->delivery());

        $mail = $this->sentMail();
        $this->assertCount(30, $mail->items);
        $this->assertSame('Post number 1 of the day', $mail->items[0]['title']);
        $this->assertSame('Post number 30 of the day', $mail->items[29]['title']);
        $this->assertSame(15, $mail->more);
        $mail->assertHasSubject('DigestLoom — Morning: 45 new posts');
        $mail->assertSeeInHtml('<a href="https://digest.example/" style="color: #374151;">and 15 more</a>', false);
        $this->assertSame(30, $this->user->digestDeliveries()->sole()->item_count);
    }

    public function test_duplicates_are_collapsed_as_in_the_app(): void
    {
        $this->newPost($this->follow(name: 'First'), 10, ['title' => 'The same story in two feeds', 'url' => 'https://example.com/story']);
        $this->newPost($this->follow(name: 'Second'), 20, ['title' => 'The same story in two feeds', 'url' => 'https://example.com/story']);

        $this->runJob($this->delivery());

        $mail = $this->sentMail();
        $this->assertSame(['The same story in two feeds'], $this->titles($mail));
        $this->assertSame('First', $mail->items[0]['feed']);
    }

    public function test_first_digest_covers_one_period(): void
    {
        $feed = $this->follow();
        $this->newPost($feed, 23 * 60, ['title' => 'Within the day']);
        $this->newPost($feed, 25 * 60, ['title' => 'The day before']);

        $this->runJob($this->delivery());

        $this->assertSame(['Within the day'], $this->titles($this->sentMail()));
    }

    public function test_first_weekly_digest_covers_one_week(): void
    {
        $this->configure(['frequency' => 'weekly', 'weekday' => 1]);
        $feed = $this->follow();
        $this->newPost($feed, 6 * 24 * 60, ['title' => 'Within the week']);
        $this->newPost($feed, 8 * 24 * 60, ['title' => 'The week before']);

        $this->runJob($this->delivery());

        $mail = $this->sentMail();
        $this->assertSame(['Within the week'], $this->titles($mail));
        $mail->assertHasSubject('DigestLoom — Morning: 1 new post');
    }

    public function test_posts_after_the_due_time_wait_for_the_next_digest(): void
    {
        $feed = $this->follow();
        $this->newPost($feed, 10, ['title' => 'Before']);
        $this->newPost($feed, -1, ['title' => 'After']);

        $this->runJob($this->delivery());

        $this->assertSame(['Before'], $this->titles($this->sentMail()));
    }

    public function test_quiet_day_sends_nothing_and_the_next_digest_lists_the_new_posts(): void
    {
        $feed = $this->follow();
        $this->delivery('2026-11-08 06:00', DigestDelivery::SENT);
        // First seen before the last sent digest, so it was in that one
        $this->newPost($feed, 25 * 60, ['title' => 'Already sent']);
        $quiet = $this->delivery();

        $this->runJob($quiet);

        Mail::assertNothingSent();
        $this->assertSame(DigestDelivery::SKIPPED_EMPTY, $quiet->refresh()->status);
        $this->assertSame(0, $quiet->item_count);
        $this->assertNull($quiet->sent_at);

        $this->newPost($feed, -12 * 60, ['title' => 'On the next day']);
        $this->runJob($this->delivery('2026-11-10 06:00'));

        $this->assertSame(['On the next day'], $this->titles($this->sentMail()));
    }

    public function test_next_digest_covers_everything_since_the_last_sent_one(): void
    {
        $feed = $this->follow();
        $this->delivery('2026-11-07 06:00', DigestDelivery::SENT);
        $this->newPost($feed, 3 * 24 * 60, ['title' => 'Already sent']);
        // The 2026-11-08 digest failed and 2026-11-09 was quiet
        $this->delivery('2026-11-08 06:00', DigestDelivery::FAILED);
        $this->newPost($feed, 36 * 60, ['title' => 'From the failed period']);
        $this->delivery('2026-11-09 06:00', DigestDelivery::SKIPPED_EMPTY);
        $this->newPost($feed, -12 * 60, ['title' => 'From today']);

        $this->runJob($this->delivery('2026-11-10 06:00'));

        $this->assertSame(['From today', 'From the failed period'], $this->titles($this->sentMail()));
    }

    public function test_job_that_runs_again_sends_nothing_more(): void
    {
        $this->newPost($this->follow(), 10);
        $delivery = $this->delivery();

        $this->runJob($delivery);
        $this->runJob($delivery);

        Mail::assertSentCount(1);
    }

    public function test_failed_mail_keeps_the_delivery_pending_for_the_retry_and_the_last_failure_marks_it_failed(): void
    {
        $this->newPost($this->follow(), 10);
        $delivery = $this->delivery();
        Mail::shouldReceive('to->sendNow')->andThrow(new RuntimeException('Connection refused'));

        try {
            $this->runJob($delivery);
            $this->fail('The mail failure must reach the queue.');
        } catch (RuntimeException) {
        }
        $this->assertSame(DigestDelivery::PENDING, $delivery->refresh()->status);

        (new SendDigestJob($delivery->id))->failed(new RuntimeException('Connection refused'));
        $this->assertSame(DigestDelivery::FAILED, $delivery->refresh()->status);
        $this->assertNull($delivery->sent_at);
    }

    public function test_failure_never_overwrites_a_sent_delivery(): void
    {
        $delivery = $this->delivery(status: DigestDelivery::SENT);

        (new SendDigestJob($delivery->id))->failed(new RuntimeException('late'));

        $this->assertSame(DigestDelivery::SENT, $delivery->refresh()->status);
    }

    public function test_each_digest_has_its_own_previous_send_tags_and_summary(): void
    {
        $news = $this->follow(['news'], name: 'News Feed');
        $tech = $this->follow(['tech'], name: 'Tech Feed');
        $this->newPost($news, 30, ['title' => 'News post']);
        $this->newPost($tech, 30, ['title' => 'Old tech post']);
        $this->newPost($tech, 5, ['title' => 'New tech post']);
        $this->configure(['tags' => ['news']]);
        $weekend = $this->user->digests()->create(['name' => 'Weekend', 'frequency' => 'daily', 'hour' => 7, 'tags' => ['tech'], 'enabled' => true]);
        // This digest was sent 20 minutes before the due time, so only newer posts are new for it; the other one was never sent
        $weekend->deliveries()->create(['user_id' => $this->user->id, 'period_start' => Carbon::parse(self::DUE, 'UTC')->subMinutes(20), 'status' => DigestDelivery::SENT]);

        $this->runJob($this->delivery());
        $this->assertSame(['News post'], $this->titles($this->sentMail()));

        Mail::fake();
        $delivery = $weekend->deliveries()->create(['user_id' => $this->user->id, 'period_start' => Carbon::parse(self::DUE, 'UTC'), 'status' => DigestDelivery::PENDING]);
        $this->runJob($delivery);
        $this->assertSame(['New tech post'], $this->titles($this->sentMail()));
        $this->sentMail()->assertHasSubject('DigestLoom — Weekend: 1 new post');
    }

    public function test_the_summary_is_written_only_for_the_digest_that_asks_for_it(): void
    {
        Http::fake(['*' => Http::response(['choices' => [['message' => ['content' => 'The overview.']]]])]);
        $feed = $this->follow();
        $this->newPost($feed, 30, ['title' => 'A post']);
        $this->configure(['ai_summary' => true], ['ai_provider' => 'openai', 'ai_model' => 'gpt-test', 'ai_api_key' => 'sk-1']);
        $plain = $this->user->digests()->create(['name' => 'Plain', 'frequency' => 'daily', 'hour' => 7, 'tags' => [], 'ai_summary' => false, 'enabled' => true]);

        $withSummary = $this->delivery();
        $this->runJob($withSummary);
        $withoutSummary = $plain->deliveries()->create(['user_id' => $this->user->id, 'period_start' => Carbon::parse(self::DUE, 'UTC'), 'status' => DigestDelivery::PENDING]);
        $this->runJob($withoutSummary);

        $this->assertTrue($withSummary->fresh()->summary_included);
        $this->assertFalse($withoutSummary->fresh()->summary_included);
        Http::assertSentCount(1);
    }

    public function test_digest_turned_off_after_queueing_sends_nothing(): void
    {
        $this->newPost($this->follow(), 10);
        $delivery = $this->delivery();
        $this->configure(['enabled' => false]);

        $this->runJob($delivery);

        Mail::assertNothingSent();
        $this->assertFalse(DigestDelivery::query()->whereKey($delivery->id)->exists());
    }

    public function test_suspended_after_queueing_sends_nothing(): void
    {
        $this->newPost($this->follow(), 10);
        $delivery = $this->delivery();
        $this->user->forceFill(['suspended_at' => now()])->save();

        $this->runJob($delivery);

        Mail::assertNothingSent();
        $this->assertFalse(DigestDelivery::query()->whereKey($delivery->id)->exists());
    }

    public function test_email_no_longer_verified_sends_nothing(): void
    {
        $this->newPost($this->follow(), 10);
        $delivery = $this->delivery();
        $this->user->forceFill(['email_verified_at' => null])->save();

        $this->runJob($delivery);

        Mail::assertNothingSent();
    }

    public function test_reading_the_feeds_does_not_count_as_an_access(): void
    {
        $feed = $this->follow();
        $this->newPost($feed, 10);

        $this->runJob($this->delivery());

        $this->sentMail();
        $this->assertSame(1000, $feed->refresh()->last_accessed_at);
    }

    public function test_due_time_sends_exactly_one_digest_across_two_runs_and_a_retried_job(): void
    {
        $this->newPost($this->follow(), 10, ['title' => 'Morning news']);

        // The sync queue of the tests runs the queued job right away
        Carbon::setTestNow(Carbon::parse(self::DUE, 'UTC'));
        $this->artisan('rss:send-digests')->assertSuccessful();
        Carbon::setTestNow(Carbon::parse(self::DUE, 'UTC')->addMinutes(15));
        $this->artisan('rss:send-digests')->assertSuccessful();
        // The queue runs the job once more, as after a lost acknowledgement
        app()->call([new SendDigestJob($this->user->digestDeliveries()->sole()->id), 'handle']);

        $this->assertSame(['Morning news'], $this->titles($this->sentMail()));
        $this->assertSame(DigestDelivery::SENT, $this->user->digestDeliveries()->sole()->status);
    }

    public function test_command_queues_the_job(): void
    {
        Queue::fake();
        Carbon::setTestNow(Carbon::parse(self::DUE, 'UTC'));

        $this->artisan('rss:send-digests')->expectsOutput('Queued 1 digest(s).')->assertSuccessful();

        Queue::assertPushed(SendDigestJob::class, fn (SendDigestJob $job) => $job->timeout < (int) config('queue.connections.database.retry_after'));
    }

    protected function withSummary(string $reply = 'A short overview.', int $status = 200): void
    {
        $this->configure(['ai_summary' => true], ['ai_provider' => 'openai', 'ai_model' => 'gpt-test', 'ai_api_key' => 'sk-1']);
        Http::fake(['https://api.openai.com/v1/chat/completions' => $status === 200
            ? Http::response(['choices' => [['message' => ['content' => $reply]]]])
            : Http::response('{"error":"down"}', $status)]);
    }

    public function test_summary_included(): void
    {
        $this->withSummary("Twelve posts about kernels.\nAnd more.");
        $feed = $this->follow();
        foreach (range(1, 12) as $i) {
            $this->newPost($feed, $i, ['title' => "Kernel story {$i}"]);
        }
        $quota = app(Quota::class);
        $left = $quota->generationsLeft($this->user);

        $this->runJob($delivery = $this->delivery());

        $mail = $this->sentMail();
        $this->assertSame("Twelve posts about kernels.\nAnd more.", $mail->summary);
        $html = $mail->render();
        $this->assertLessThan(strpos($html, 'Kernel story 1'), strpos($html, 'Twelve posts about kernels.'));
        $mail->assertSeeInText("Twelve posts about kernels.\nAnd more.\n\nKernel story 1", false);
        $this->assertTrue($delivery->refresh()->summary_included);
        $this->assertSame($left - 1, $quota->generationsLeft($this->user));
        Http::assertSent(fn (Request $request) => str_contains($request['messages'][1]['content'], '12. Title: Kernel story 12'));
    }

    public function test_provider_fails(): void
    {
        $this->withSummary(status: 500);
        $this->newPost($this->follow(), 10);
        $shared = $this->user->sharedPosts()->create(['url' => 'https://example.com/s', 'title' => 'Shared', 'description' => '', 'published_at' => 0, 'thumbnail' => '', 'source' => '', 'feed' => [], 'feeds' => [], 'shared_at' => 1]);
        $text = $shared->texts()->create(['network' => Network::LinkedIn, 'text' => 'Ready text', 'status' => ShareText::READY]);

        $this->runJob($delivery = $this->delivery());

        $mail = $this->sentMail();
        $this->assertNull($mail->summary);
        $this->assertSame(DigestDelivery::SENT, $delivery->refresh()->status);
        $this->assertFalse($delivery->summary_included);
        $this->assertSame(['text' => 'Ready text', 'status' => ShareText::READY, 'error' => null], $text->refresh()->only(['text', 'status', 'error']));
    }

    public function test_generations_used_up(): void
    {
        config(['limits.ai_generations_per_day' => 1]);
        $this->withSummary();
        // Used shortly before the digest, within the 24-hour window
        Carbon::setTestNow(Carbon::parse(self::DUE, 'UTC')->subHour());
        app(Quota::class)->useGeneration($this->user);
        $this->newPost($this->follow(), 10);

        $this->runJob($delivery = $this->delivery());

        Http::assertNothingSent();
        $this->assertNull($this->sentMail()->summary);
        $this->assertFalse($delivery->refresh()->summary_included);
    }

    public function test_markup_in_the_summary_is_shown_literally(): void
    {
        $this->withSummary('Read this: <a href="https://evil.example">click</a>');
        $this->newPost($this->follow(), 10);

        $this->runJob($this->delivery());

        $html = $this->sentMail()->render();
        $this->assertStringContainsString('Read this: &lt;a href=&quot;https://evil.example&quot;&gt;click&lt;/a&gt;', $html);
        $this->assertStringNotContainsString('href="https://evil.example"', $html);
    }

    public function test_no_summary_requested_without_the_switch(): void
    {
        $this->withSummary();
        $this->configure(['ai_summary' => false]);
        $this->newPost($this->follow(), 10);

        $this->runJob($this->delivery());

        Http::assertNothingSent();
        $this->assertNull($this->sentMail()->summary);
    }

    public function test_provider_removed_since_saving_uses_no_generation(): void
    {
        $this->withSummary();
        $this->configure([], ['ai_api_key' => null]);
        $this->newPost($this->follow(), 10);
        $left = app(Quota::class)->generationsLeft($this->user);

        $this->runJob($this->delivery());

        Http::assertNothingSent();
        $this->assertNull($this->sentMail()->summary);
        $this->assertSame($left, app(Quota::class)->generationsLeft($this->user));
    }

    public function test_retry_after_a_mail_failure_sends_without_a_second_summary(): void
    {
        $this->withSummary();
        $this->newPost($this->follow(), 10);
        $delivery = $this->delivery();
        $job = (new SendDigestJob($delivery->id))->withFakeQueueInteractions();
        $job->job->attempts = 2;

        Carbon::setTestNow($delivery->period_start->copy()->addMinutes(2));
        app()->call([$job, 'handle']);

        Http::assertNothingSent();
        $this->assertNull($this->sentMail()->summary);
    }

    public function test_a_post_lists_the_users_custom_links_in_both_parts(): void
    {
        $feed = $this->follow();
        $this->newPost($feed, 10, ['title' => 'Linked', 'url' => 'https://example.com/linked', 'description' => 'About it']);
        $this->addLink('https://example.com/linked', 'https://web.archive.org/web/2026/https://example.com/linked', 'Archive');
        $this->addLink('https://example.com/linked', 'https://www.example.org/read/2');

        $this->runJob($this->delivery());

        $mail = $this->sentMail();
        $this->assertSame(['Archive', null], array_column($mail->items[0]['links'], 'label'));

        $html = $mail->render();
        $this->assertStringContainsString('Links:', $html);
        $this->assertStringContainsString('<a href="https://web.archive.org/web/2026/https://example.com/linked" style="color: #374151;">Archive</a>', $html);
        $this->assertStringContainsString('<a href="https://www.example.org/read/2" style="color: #374151;">example.org</a>', $html);

        $text = $this->textPart($mail);
        $this->assertStringContainsString("Links:\n- Archive: https://web.archive.org/web/2026/https://example.com/linked\n- example.org: https://www.example.org/read/2", $text);
    }

    public function test_another_users_links_are_not_in_the_digest(): void
    {
        $feed = $this->follow();
        $this->newPost($feed, 10, ['title' => 'Linked', 'url' => 'https://example.com/linked']);
        $other = User::factory()->create();
        $other->customLinks()->create([
            'post_url' => 'https://example.com/linked',
            'post_hash' => sha1('https://example.com/linked'),
            'url' => 'https://example.com/secret',
            'label' => 'Only theirs',
            'position' => 1,
        ]);

        $this->runJob($this->delivery());

        $mail = $this->sentMail();
        $this->assertSame([], $mail->items[0]['links']);
        $this->assertStringNotContainsString('Links:', $mail->render());
    }

    public function test_a_label_with_markup_is_escaped(): void
    {
        $feed = $this->follow();
        $this->newPost($feed, 10, ['title' => 'Linked', 'url' => 'https://example.com/linked']);
        $this->addLink('https://example.com/linked', 'https://example.com/a', '<b>x</b>');

        $this->runJob($this->delivery());

        $mail = $this->sentMail();
        $html = $mail->render();
        $this->assertStringContainsString('&lt;b&gt;x&lt;/b&gt;', $html);
        $this->assertStringNotContainsString('<b>x</b>', $html);

        // The text part decodes entities on purpose, so the label shows as it was typed
        $this->assertStringContainsString('- <b>x</b>: https://example.com/a', $this->textPart($mail));
    }

    protected function addLink(string $postUrl, string $url, ?string $label = null): void
    {
        $this->user->customLinks()->create([
            'post_url' => $postUrl,
            'post_hash' => sha1($postUrl),
            'url' => $url,
            'label' => $label,
            'position' => (int) $this->user->customLinks()->where('post_hash', sha1($postUrl))->max('position') + 1,
        ]);
    }

    /**
     * The plain-text view of a sent digest, with the data the mailable passes to it.
     */
    protected function textPart(DigestMail $mail): string
    {
        $content = $mail->content();

        return view($content->text, [
            ...$content->with,
            'name' => $mail->name,
            'frequency' => $mail->frequency,
            'items' => $mail->items,
            'unsubscribeUrl' => $mail->unsubscribeUrl,
            'more' => $mail->more,
            'summary' => $mail->summary,
        ])->render();
    }
}
