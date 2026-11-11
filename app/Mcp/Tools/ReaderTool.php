<?php

namespace App\Mcp\Tools;

use App\Config\AppSettings;
use App\Mcp\UserPosts;
use App\Limits\QuotaExceeded;
use App\Mcp\Failure;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Closure;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Tool;

/**
 * Base of the tools: they act for the user the token belongs to, in the account's time zone.
 */
abstract class ReaderTool extends Tool
{
    protected function user(): User
    {
        /** @var User */
        return Auth::user();
    }

    protected function timezone(): string
    {
        return app(AppSettings::class)->timezone();
    }

    protected function posts(): UserPosts
    {
        return new UserPosts($this->user(), $this->timezone());
    }

    /**
     * Run the tool's work, turning a refused quota or plan into a structured error result.
     */
    protected function attempt(Closure $work): Response|ResponseFactory
    {
        try {
            return $work();
        } catch (QuotaExceeded $exception) {
            return Failure::fromQuota($exception);
        }
    }
}
