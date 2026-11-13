<?php

namespace Tests\Feature\Mail;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Monolog\Handler\TestHandler;
use Monolog\Logger;
use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\AbstractTransport;
use Symfony\Component\Mime\Email;
use Tests\Fakes\TestAccountMail;
use Tests\TestCase;

final class AccountMailTest extends TestCase
{
    use RefreshDatabase;

    protected const string TOKEN = 'secret-token-0123456789abcdefghijklmnopq';

    protected function setUp(): void
    {
        parent::setUp();
        TestAccountMail::registerViews();
        config([
            'app.name' => 'DigestLoom',
            'app.url' => 'https://digest.example',
            'mail.from' => ['address' => 'hello@digest.example', 'name' => 'DigestLoom'],
        ]);
    }

    public function test_is_queued_with_retries(): void
    {
        Mail::fake();

        Mail::to('dana@example.org')->send(new TestAccountMail(self::TOKEN));

        Mail::assertQueued(TestAccountMail::class, fn (TestAccountMail $mail) => $mail->hasTo('dana@example.org') && $mail->tries === 3 && $mail->backoff !== []);
        Mail::assertNothingSent();
    }

    public function test_queued_job_does_not_store_the_link_in_plain_text(): void
    {
        config(['queue.default' => 'database']);

        Mail::to('dana@example.org')->send(new TestAccountMail(self::TOKEN));

        $payload = DB::table('jobs')->value('payload');
        $this->assertNotNull($payload);
        $this->assertStringNotContainsString(self::TOKEN, $payload);
        $this->assertStringNotContainsString('dana@example.org', $payload);
    }

    public function test_html_and_text_name_the_app_and_the_reason_and_load_nothing_remote(): void
    {
        $mail = new TestAccountMail(self::TOKEN);
        $html = $mail->render();

        $mail->assertSeeInHtml('DigestLoom')
            ->assertSeeInHtml('https://digest.example/test/' . self::TOKEN)
            ->assertSeeInHtml("because a test asked for it", false)
            ->assertSeeInText('DigestLoom')
            ->assertSeeInText('Use this link & enjoy: https://digest.example/test/' . self::TOKEN, false)
            ->assertSeeInText("You're getting this email because a test asked for it.", false);
        // The brand logos are embedded in the message, which assertions see inlined as data URIs
        $this->assertSame(2, substr_count($html, '<img src="data:image/png;base64,'));
        $this->assertStringNotContainsString('src="http', $html);
        $this->assertStringNotContainsString('<link', $html);
        $this->assertStringNotContainsString('url(', $html);
    }

    public function test_sent_by_the_queue_from_the_configured_sender_with_both_parts(): void
    {
        config(['mail.default' => 'array']);

        Mail::to('dana@example.org')->send(new TestAccountMail(self::TOKEN));

        $messages = Mail::mailer('array')->getSymfonyTransport()->messages();
        $this->assertCount(1, $messages);
        $email = $messages[0]->getOriginalMessage();
        $this->assertInstanceOf(Email::class, $email);
        $this->assertEquals('"DigestLoom" <hello@digest.example>', $email->getFrom()[0]->toString());
        $this->assertStringContainsString('https://digest.example/test/' . self::TOKEN, $email->getHtmlBody());
        $this->assertStringContainsString('https://digest.example/test/' . self::TOKEN, $email->getTextBody());
    }

    public function test_failed_delivery_logs_recipient_and_type_without_the_token(): void
    {
        Mail::extend('refusing', fn () => new class () extends AbstractTransport {
            protected function doSend(SentMessage $message): void
            {
                throw new TransportException('Connection could not be established with host "mail.example:587"');
            }

            public function __toString(): string
            {
                return 'refusing://';
            }
        });
        config([
            'mail.mailers.refusing' => ['transport' => 'refusing'],
            'mail.default' => 'refusing',
            'logging.channels.capture' => ['driver' => 'monolog', 'handler' => TestHandler::class],
            'logging.default' => 'capture',
        ]);

        try {
            // The sync queue of the tests runs the job right away and passes the failure on after recording it
            Mail::to('dana@example.org')->send(new TestAccountMail(self::TOKEN));
            $this->fail('The refusing mailer must fail.');
        } catch (TransportException) {
        }

        $logger = Log::channel('capture')->getLogger();
        $this->assertInstanceOf(Logger::class, $logger);
        $handler = $logger->getHandlers()[0];
        $this->assertInstanceOf(TestHandler::class, $handler);
        $records = $handler->getRecords();
        $this->assertCount(1, $records);
        $this->assertEquals('Account email could not be sent', $records[0]->message);
        $this->assertEquals('TestAccountMail', $records[0]->context['mail']);
        $this->assertEquals(['dana@example.org'], $records[0]->context['to']);
        $this->assertStringContainsString('Connection could not be established', $records[0]->context['error']);
        $this->assertStringNotContainsString(self::TOKEN, json_encode(array_map(fn ($record) => $record->toArray(), $records)));
    }
}
