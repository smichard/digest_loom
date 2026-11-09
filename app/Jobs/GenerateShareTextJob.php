<?php

namespace App\Jobs;

use App\Models\ShareText;
use App\Share\ShareTextException;
use App\Share\ShareTextGenerator;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Generate one network's share text of a share list entry. The text is written only while it is pending,
 * so a generated text is never replaced.
 */
class GenerateShareTextJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;

    /**
     * One attempt only: every attempt is a paid request, a failure is retried from the share view.
     */
    public int $tries = 1;

    public int $timeout = 90;

    public function __construct(
        public readonly int $shareTextId
    ) {
    }

    public function handle(ShareTextGenerator $generator): void
    {
        $shareText = $this->pendingText();
        if (!$shareText) {
            return;
        }

        try {
            $text = $generator->generate($shareText->sharedPost, $shareText->network);
        } catch (ShareTextException $exception) {
            $this->markFailed($exception->getMessage());
            return;
        }

        // Read again: the entry may have been removed while the provider was answering
        $this->pendingText()?->update(['text' => $text, 'status' => ShareText::READY, 'error' => null]);
    }

    /**
     * Called by the queue when the job dies, e.g. on a timeout or an unexpected exception.
     */
    public function failed(?Throwable $exception): void
    {
        if ($exception) {
            Log::error('Share text generation failed', ['share_text_id' => $this->shareTextId, 'exception' => $exception->getMessage()]);
        }
        $this->markFailed('The text could not be generated.');
    }

    protected function markFailed(string $error): void
    {
        $this->pendingText()?->update(['status' => ShareText::FAILED, 'error' => mb_substr($error, 0, 500)]);
    }

    protected function pendingText(): ?ShareText
    {
        return ShareText::query()->with('sharedPost.user')->whereKey($this->shareTextId)->where('status', ShareText::PENDING)->first();
    }
}
