<?php

namespace App\Http\Controllers;

use App\Models\Newsletter;
use App\Models\NewsletterTemplate;
use App\Newsletter\NewsletterProfile;
use App\Newsletter\NewsletterRecipients;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * The Newsletter settings menu's actions: the newsletter's name and archive, the templates and the recipients. The menu itself is rendered with the
 * other settings menus.
 */
class NewsletterSettingsController extends Controller
{
    public const string TOO_MANY_TEMPLATES = 'You can keep at most ' . NewsletterTemplate::MAX . ' templates.';

    /**
     * Save the newsletter's name, introduction and archive toggle. A name whose handle is taken, reserved or too
     * short is refused and nothing changes.
     */
    public function saveProfile(Request $request): JsonResponse
    {
        $user = $this->currentUser();
        $data = $request->validate([
            'name' => ['required', 'string', 'min:' . Newsletter::MIN_NAME, 'max:' . Newsletter::MAX_NAME],
            'introduction' => ['nullable', 'string', 'max:' . Newsletter::MAX_INTRODUCTION],
            'archive_public' => ['required', 'boolean'],
        ]);
        $refused = NewsletterProfile::save($user, trim($data['name']), $data['introduction'] ?? '', (bool) $data['archive_public']);
        if ($refused !== null) {
            throw ValidationException::withMessages(['name' => $refused]);
        }

        return response()->json(NewsletterProfile::props($user));
    }

    /**
     * Save a new template, or change one of the user's templates.
     */
    public function saveTemplate(Request $request, ?int $template = null): JsonResponse
    {
        $user = $this->currentUser();
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'header' => ['nullable', 'string', 'max:2000'],
            'footer' => ['nullable', 'string', 'max:2000'],
            'accent_color' => ['required', 'string', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'layout' => ['required', 'string', Rule::in(NewsletterTemplate::LAYOUTS)],
        ], [
            'accent_color.regex' => 'The accent colour must be a colour like #2563eb.',
        ]);
        $values = [
            ...$data,
            'header' => $data['header'] ?? '',
            'footer' => $data['footer'] ?? '',
            'accent_color' => strtolower($data['accent_color']),
        ];

        if ($template !== null) {
            $saved = $user->newsletterTemplates()->findOrFail($template);
            $saved->update($values);

            return response()->json(['id' => $saved->id]);
        }

        if ($user->newsletterTemplates()->count() >= NewsletterTemplate::MAX) {
            throw ValidationException::withMessages(['template' => self::TOO_MANY_TEMPLATES]);
        }
        $created = $user->newsletterTemplates()->create([
            ...$values,
            'position' => (int) $user->newsletterTemplates()->max('position') + 1,
        ]);

        return response()->json(['id' => $created->id]);
    }

    /**
     * Delete a template. A draft that used it falls back to the first remaining template, or to Default; sent
     * editions keep the values they were sent with.
     */
    public function destroyTemplate(int $template): Response
    {
        $this->currentUser()->newsletterTemplates()->findOrFail($template)->delete();

        return response()->noContent();
    }

    /**
     * Add recipients, several at once, and answer with the result of each address.
     */
    public function storeRecipients(Request $request, NewsletterRecipients $recipients): JsonResponse
    {
        $input = $request->validate(['addresses' => ['required', 'string', 'max:50000']])['addresses'];

        return response()->json(['results' => $recipients->add($this->currentUser(), $input)]);
    }

    /**
     * Send a pending recipient the confirmation mail again.
     */
    public function resendRecipient(int $recipient, NewsletterRecipients $recipients): Response
    {
        $user = $this->currentUser();
        $refused = $recipients->resend($user, $user->newsletterRecipients()->findOrFail($recipient));
        if ($refused !== null) {
            throw ValidationException::withMessages(['recipient' => $refused]);
        }

        return response()->noContent();
    }

    /**
     * Remove a recipient: no later editions or confirmation mails. An unsubscribed address stays suppressed.
     */
    public function destroyRecipient(int $recipient): Response
    {
        $this->currentUser()->newsletterRecipients()->findOrFail($recipient)->delete();

        return response()->noContent();
    }
}
