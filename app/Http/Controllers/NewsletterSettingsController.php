<?php

namespace App\Http\Controllers;

use App\Models\Newsletter;
use App\Models\NewsletterTemplate;
use App\Newsletter\NewsletterAuthorPicture;
use App\Newsletter\NewsletterHeaderImage;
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
    public const string LINKEDIN_MESSAGE = 'Enter your LinkedIn profile address, like https://www.linkedin.com/in/your-name.';
    public const string TOO_MANY_TEMPLATES = 'You can keep at most ' . NewsletterTemplate::MAX . ' templates.';

    /**
     * Save the newsletter's name, introduction, archive toggle, editions layout and author name and LinkedIn profile. An introduction over the limit is refused unless
     * it is the text already stored, so earlier longer texts survive saves that don't touch them.
     */
    public function saveProfile(Request $request): JsonResponse
    {
        $user = $this->currentUser();
        $unchanged = $request->input('introduction') === ($user->newsletter->introduction ?? '');
        $data = $request->validate([
            'name' => ['required', 'string', 'min:' . Newsletter::MIN_NAME, 'max:' . Newsletter::MAX_NAME],
            'introduction' => ['nullable', 'string', ...($unchanged ? [] : ['max:' . Newsletter::MAX_INTRODUCTION])],
            'archive_public' => ['required', 'boolean'],
            'archive_layout' => ['sometimes', 'string', 'in:' . Newsletter::LAYOUT_LIST . ',' . Newsletter::LAYOUT_GALLERY],
            'author_name' => ['nullable', 'string', 'max:' . Newsletter::MAX_AUTHOR_NAME],
            'author_linkedin' => ['nullable', 'string', 'max:200', 'regex:' . Newsletter::LINKEDIN_PATTERN],
        ], [
            'introduction.max' => 'The description can have at most ' . Newsletter::MAX_INTRODUCTION . ' characters.',
            'author_name.max' => 'The name can have at most ' . Newsletter::MAX_AUTHOR_NAME . ' characters.',
            'author_linkedin.max' => self::LINKEDIN_MESSAGE,
            'author_linkedin.regex' => self::LINKEDIN_MESSAGE,
        ]);
        NewsletterProfile::save(
            $user,
            trim($data['name']),
            $data['introduction'] ?? '',
            (bool) $data['archive_public'],
            trim($data['author_name'] ?? '') ?: null,
            trim($data['author_linkedin'] ?? '') ?: null,
            $data['archive_layout'] ?? null,
        );

        return response()->json(NewsletterProfile::props($user));
    }

    /**
     * Replace the header image. The newsletter must exist, so a user who has not saved a name yet gets a 404.
     */
    public function storeHeaderImage(Request $request, NewsletterHeaderImage $images): JsonResponse
    {
        $user = $this->currentUser();
        $newsletter = $user->newsletter ?? abort(404);
        $file = $request->validate(['image' => ['required', 'file']])['image'];

        $refused = $images->store($newsletter, (string) file_get_contents($file->getRealPath()));
        if ($refused !== null) {
            throw ValidationException::withMessages(['image' => $refused]);
        }
        $user->unsetRelation('newsletter');

        return response()->json(NewsletterProfile::props($user));
    }

    /**
     * Remove the header image and its files.
     */
    public function destroyHeaderImage(NewsletterHeaderImage $images): JsonResponse
    {
        $user = $this->currentUser();
        $images->remove($user->newsletter ?? abort(404));
        $user->unsetRelation('newsletter');

        return response()->json(NewsletterProfile::props($user));
    }

    /**
     * Replace the author's profile picture. The newsletter must exist, so a user who has not saved a title yet gets a 404.
     */
    public function storeAuthorPicture(Request $request, NewsletterAuthorPicture $pictures): JsonResponse
    {
        $user = $this->currentUser();
        $newsletter = $user->newsletter ?? abort(404);
        $file = $request->validate(['picture' => ['required', 'file']])['picture'];

        $refused = $pictures->store($newsletter, (string) file_get_contents($file->getRealPath()));
        if ($refused !== null) {
            throw ValidationException::withMessages(['picture' => $refused]);
        }
        $user->unsetRelation('newsletter');

        return response()->json(NewsletterProfile::props($user));
    }

    /**
     * Remove the author's profile picture and its files.
     */
    public function destroyAuthorPicture(NewsletterAuthorPicture $pictures): JsonResponse
    {
        $user = $this->currentUser();
        $pictures->remove($user->newsletter ?? abort(404));
        $user->unsetRelation('newsletter');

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
