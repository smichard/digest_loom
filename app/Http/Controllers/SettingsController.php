<?php

namespace App\Http\Controllers;

use App\Billing\Billing;
use App\Billing\Entitlements;
use App\Billing\PaddleClient;
use App\Billing\Plan;
use App\Config\AppSettings;
use App\Digest\DigestRules;
use App\Digest\Digests;
use App\Feeds\UserFeeds;
use App\Limits\Quota;
use App\Mcp\McpMenu;
use App\Newsletter\NewsletterDesign;
use App\Newsletter\NewsletterProfile;
use App\Newsletter\NewsletterRecipients;
use App\Newsletter\Newsletters;
use App\Models\Digest;
use App\Models\Feed;
use App\Models\NewsletterRecipient;
use App\Models\User;
use App\Models\UserFeed;
use App\Share\Network;
use DateTimeZone;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use XMLWriter;

class SettingsController extends Controller
{
    // Namespace of the attributes that make an OPML export lossless for this application
    protected const string OPML_NAMESPACE = 'urn:digest-loom:opml:1';

    public const string DIGEST_NEEDS_EMAIL = DigestRules::NEEDS_EMAIL;

    private const CSS_NAMED_COLORS = ' aliceblue antiquewhite aqua aquamarine azure beige bisque black blanchedalmond blue blueviolet brown burlywood cadetblue chartreuse chocolate coral cornflowerblue cornsilk crimson cyan darkblue darkcyan darkgoldenrod darkgray darkgreen darkgrey darkkhaki darkmagenta darkolivegreen darkorange darkorchid darkred darksalmon darkseagreen darkslateblue darkslategray darkslategrey darkturquoise darkviolet deeppink deepskyblue dimgray dimgrey dodgerblue firebrick floralwhite forestgreen fuchsia gainsboro ghostwhite gold goldenrod gray green greenyellow grey honeydew hotpink indianred indigo ivory khaki lavender lavenderblush lawngreen lemonchiffon lightblue lightcoral lightcyan lightgoldenrodyellow lightgray lightgreen lightgrey lightpink lightsalmon lightseagreen lightskyblue lightslategray lightslategrey lightsteelblue lightyellow lime limegreen linen magenta maroon mediumaquamarine mediumblue mediumorchid mediumpurple mediumseagreen mediumslateblue mediumspringgreen mediumturquoise mediumvioletred midnightblue mintcream mistyrose moccasin navajowhite navy oldlace olive olivedrab orange orangered orchid palegoldenrod palegreen paleturquoise palevioletred papayawhip peachpuff peru pink plum powderblue purple rebeccapurple red rosybrown royalblue saddlebrown salmon sandybrown seagreen seashell sienna silver skyblue slateblue slategray slategrey snow springgreen steelblue tan teal thistle tomato transparent turquoise violet wheat white whitesmoke yellow yellowgreen currentcolor ';

    public function show(AppSettings $settings, string $section = 'general')
    {
        abort_if($section === 'digest' && !Digests::available(), 404);
        abort_if($section === 'newsletter' && !Newsletters::available(), 404);
        abort_if($section === 'plan' && !Billing::active(), 404);
        $newsletterNote = $this->planNote('newsletter', Plan::newsletterMessage());

        return Inertia::render('Settings', [
            'section' => $section,
            'general' => [
                'theme' => $settings->theme(),
                'dark_background' => $settings->savedDarkBackground(),
                // What the dark background falls back to when no colour is saved
                'default_dark_background' => AppSettings::normalizeColor(config('app.dark_background')) ?? AppSettings::DEFAULT_DARK_BACKGROUND,
                'autoplay_enabled' => $settings->autoplayEnabled(),
                'autoplay_seconds' => $settings->autoplayInterval(),
            ],
            'autoplayIntervals' => AppSettings::AUTOPLAY_INTERVALS,
            'rows' => $this->feedRows(),
            // 0 when unlimited, then no count is shown
            'feedLimit' => $this->feedLimit(),
            'account' => $this->account(),
            // The saved API key is never sent to the browser, only whether there is one
            'ai' => [
                'provider' => $settings->aiProvider(),
                'endpoint' => $settings->savedAiEndpoint(),
                'model' => $settings->aiModel(),
                'has_api_key' => $settings->hasAiApiKey(),
                'api_key_unreadable' => $settings->hasUnreadableAiApiKey(),
                'fixed_endpoints' => AppSettings::AI_ENDPOINTS,
                'default_models' => AppSettings::AI_DEFAULT_MODELS,
                // The upgrade note when the user's plan has no AI share texts
                'upgrade' => $this->planNote('ai', Plan::aiMessage()),
            ],
            // The MCP block of the AI menu; null elsewhere and when the operator switched MCP off
            'mcp' => $section === 'ai' ? app(McpMenu::class)->for(Auth::user()) : null,
            'social' => [
                'networks' => Network::options(),
                'share_networks' => array_map(fn (Network $network) => $network->value, $settings->shareNetworks()),
                'generate_on_add' => $settings->generateOnAdd(),
                'mastodon_instance' => $settings->mastodonInstance(),
                'system_prompts' => $this->networkMap(fn (Network $network) => $settings->aiSystemPrompt($network)),
                'default_system_prompts' => $this->networkMap(fn (Network $network) => $network->defaultPrompt()),
            ],
            // Null when the installation has no digests, then the menu is not shown
            'digest' => Digests::available() ? $this->digest($settings) : null,
            // Only on the Newsletter menu itself, and there the upgrade note instead when the plan has no newsletters
            'newsletter_menu' => $section === 'newsletter' && $newsletterNote === null ? $this->newsletterMenu() : null,
            'newsletter_upgrade' => $section === 'newsletter' ? $newsletterNote : null,
            // Only on the Favorites menu itself
            'favorites' => $section === 'favorites' ? FavoritesSettingsController::props(Auth::user()) : null,
            // Whether the Plan menu is shown; its values (with Paddle's prices) only on the Plan menu itself
            'billing' => Billing::active(),
            'plan' => $section === 'plan' ? $this->plan() : null,
            // Whether the left pane links the admin console
            'admin' => Gate::allows('admin'),
        ]);
    }

    public function update(Request $request, AppSettings $settings): Response
    {
        $data = $request->validate([
            'theme' => ['required', 'string', Rule::in(AppSettings::THEMES)],
            'dark_background' => ['nullable', 'string', 'regex:/^#([0-9a-fA-F]{3}){1,2}$/'],
            'autoplay_enabled' => ['required', 'boolean'],
            'autoplay_seconds' => ['required', 'integer', Rule::in(AppSettings::AUTOPLAY_INTERVALS)],
        ]);

        $settings->save([
            'theme' => $data['theme'],
            'dark_background' => isset($data['dark_background']) ? AppSettings::normalizeColor($data['dark_background']) : null,
            'autoplay_enabled' => $data['autoplay_enabled'] ? '1' : '0',
            'autoplay_seconds' => (string) $data['autoplay_seconds'],
        ]);

        return response()->noContent();
    }

    /**
     * Save the AI provider, model and key. An empty key keeps the saved key unless the effective endpoint changes.
     */
    public function updateAi(Request $request, AppSettings $settings): Response
    {
        $data = $request->validate([
            'provider' => ['required', 'string', Rule::in(AppSettings::AI_PROVIDERS)],
            'endpoint' => ['nullable', 'required_if:provider,openai_compatible', 'string', 'max:2048', 'regex:/^https?:\/\/\S+$/i'],
            'model' => ['required', 'string', 'max:200'],
            'api_key' => ['nullable', 'string', 'max:1000'],
            'forget_api_key' => ['nullable', 'boolean'],
        ], [
            'endpoint.required_if' => 'The endpoint is required for an OpenAI compatible provider.',
            'endpoint.regex' => 'The endpoint must start with http:// or https:// and contain no spaces.',
        ]);

        $values = [
            'ai_provider' => $data['provider'],
            'ai_model' => trim($data['model']),
        ];
        if ($data['provider'] === 'openai_compatible') {
            $values['ai_endpoint'] = rtrim($data['endpoint'], '/');
        }

        // The saved key belongs to the endpoint it was entered for: a new endpoint without a new key drops it
        $endpointChanged = $settings->aiEndpoint() !== AppSettings::effectiveEndpoint($data['provider'], $data['endpoint'] ?? null);

        $apiKey = trim($data['api_key'] ?? '');
        if ($apiKey !== '') {
            $values['ai_api_key'] = $apiKey;
        } elseif ($endpointChanged || ($data['forget_api_key'] ?? false)) {
            $values['ai_api_key'] = null;
        }

        $settings->save($values);

        return response()->noContent();
    }

    /**
     * Save the share networks, whether texts are generated on add, the Mastodon instance and the instructions per network.
     * A prompt equal to the default is not saved, so a later change of the default applies.
     * Prompts of networks that aren't sent are kept, so a deselected network keeps its instructions.
     */
    public function updateSocial(Request $request, AppSettings $settings): Response
    {
        $data = $request->validate([
            'networks' => ['sometimes', 'array', 'min:1'],
            'networks.*' => ['string', Rule::enum(Network::class)],
            'generate_on_add' => ['sometimes', 'boolean'],
            'mastodon_instance' => ['nullable', 'string', 'max:300'],
            'system_prompts' => ['nullable', 'array:' . implode(',', array_column(Network::cases(), 'value'))],
            'system_prompts.*' => ['nullable', 'string', 'max:10000'],
        ], [
            'networks.min' => 'Select at least one network.',
        ]);

        // Without "networks" the saved selection is kept
        $networks = isset($data['networks'])
            ? array_values(array_filter(Network::cases(), fn (Network $network) => in_array($network->value, $data['networks'], true)))
            : $settings->shareNetworks();
        // An empty address keeps the saved one, which stays when Mastodon is deselected
        $enteredInstance = trim((string) ($data['mastodon_instance'] ?? ''));
        $mastodonInstance = AppSettings::normalizeMastodonInstance($enteredInstance);
        if ($enteredInstance !== '' && $mastodonInstance === null) {
            throw ValidationException::withMessages(['mastodon_instance' => 'Enter only https:// and the address of your instance, e.g. https://mastodon.social.']);
        }
        if (in_array(Network::Mastodon, $networks, true) && $enteredInstance === '' && $settings->mastodonInstance() === '') {
            throw ValidationException::withMessages(['mastodon_instance' => 'Enter the address of your Mastodon instance.']);
        }

        $values = [
            'share_networks' => implode(',', array_map(fn (Network $network) => $network->value, $networks)),
        ];
        // Without "generate_on_add" the saved value is kept
        if (isset($data['generate_on_add'])) {
            $values['share_generate_on_add'] = $data['generate_on_add'] ? '1' : '0';
        }
        if ($mastodonInstance !== null) {
            $values['mastodon_instance'] = $mastodonInstance;
        }
        foreach (Network::cases() as $network) {
            if (array_key_exists($network->value, $data['system_prompts'] ?? [])) {
                $values[$network->promptKey()] = $this->customPrompt($network, $data['system_prompts'][$network->value]);
            }
        }

        $settings->save($values);

        return response()->noContent();
    }

    /**
     * Replace the user's digests with the rows sent, all or none. A row with the id of one of the user's digests
     * updates it and keeps its delivery history; any other row is new; digests not sent are deleted. Turning a
     * digest on needs a verified email and the digest plan, the summary an AI plan and provider.
     */
    public function updateDigest(Request $request, AppSettings $settings): Response
    {
        abort_unless(Digests::available(), 404);

        $user = $request->user();
        if (!$user instanceof User) {
            abort(401);
        }

        $validator = Validator::make($request->all(), [
            'digests' => ['present', 'array', 'max:' . Digest::MAX_PER_USER],
            'digests.*' => ['array'],
            'digests.*.id' => ['nullable', 'integer'],
            'digests.*.name' => ['required', 'string', 'max:50'],
            'digests.*.frequency' => ['required', 'string', Rule::in(AppSettings::DIGEST_FREQUENCIES)],
            'digests.*.weekday' => ['required', 'integer', 'between:1,7'],
            'digests.*.hour' => ['required', 'integer', 'between:0,23'],
            'digests.*.tags' => ['present', 'array', 'max:100'],
            'digests.*.tags.*' => ['string', Rule::in($this->userTags())],
            'digests.*.ai_summary' => ['required', 'boolean'],
            'digests.*.enabled' => ['required', 'boolean'],
        ], [
            'digests.max' => 'You can have at most ' . Digest::MAX_PER_USER . ' digests.',
            'digests.*.name.required' => 'A name is required.',
            'digests.*.name.max' => 'The name can have at most 50 characters.',
            'digests.*.tags.*.in' => DigestRules::TAGS_OF_FEEDS,
        ]);

        $validator->after(function ($validator) use ($request, $user, $settings) {
            $plan = Entitlements::for($user);
            $verified = DigestRules::hasVerifiedEmail($user);
            $names = [];
            foreach ((array) $request->input('digests', []) as $i => $row) {
                if (!is_array($row)) {
                    continue;
                }
                if (is_string($row['name'] ?? null) && trim($row['name']) !== '') {
                    $names[mb_strtolower(trim($row['name']))][] = $i;
                }
                if (filter_var($row['enabled'] ?? false, FILTER_VALIDATE_BOOLEAN)) {
                    if (!$verified) {
                        $validator->errors()->add("digests.{$i}.enabled", self::DIGEST_NEEDS_EMAIL);
                    } elseif (!$plan->has('digest')) {
                        $validator->errors()->add("digests.{$i}.enabled", Plan::digestMessage());
                    }
                }
                if (filter_var($row['ai_summary'] ?? false, FILTER_VALIDATE_BOOLEAN)) {
                    if (!$plan->has('ai')) {
                        $validator->errors()->add("digests.{$i}.ai_summary", Plan::aiMessage());
                    } elseif (!$settings->hasAiProvider()) {
                        $validator->errors()->add("digests.{$i}.ai_summary", DigestRules::NEEDS_PROVIDER);
                    }
                }
            }
            foreach ($names as $rows) {
                if (count($rows) > 1) {
                    foreach ($rows as $i) {
                        $validator->errors()->add("digests.{$i}.name", DigestRules::NAME_TAKEN);
                    }
                }
            }
        });

        $rows = $validator->validate()['digests'];

        DB::transaction(function () use ($rows, $user): void {
            $existing = $user->digests()->get()->keyBy('id');
            $kept = [];
            foreach ($rows as $row) {
                if (isset($row['id'], $existing[$row['id']]) && !isset($kept[$row['id']])) {
                    $kept[$row['id']] = $row;
                }
            }

            // Gone first, and the kept names out of the way, so a swap of two names doesn't hit the unique key
            $user->digests()->whereNotIn('id', array_keys($kept))->delete();
            foreach ($kept as $id => $row) {
                $existing[$id]->forceFill(['name' => bin2hex(random_bytes(8))])->save();
            }

            foreach ($rows as $row) {
                $values = [
                    'name' => trim($row['name']),
                    'frequency' => $row['frequency'],
                    // Only weekly digests use it
                    'weekday' => $row['frequency'] === 'weekly' ? $row['weekday'] : 1,
                    'hour' => $row['hour'],
                    'tags' => array_values(array_unique($row['tags'])),
                    'ai_summary' => (bool) $row['ai_summary'],
                    'enabled' => (bool) $row['enabled'],
                ];
                $id = $row['id'] ?? null;
                if ($id !== null && isset($kept[$id]) && $kept[$id] === $row) {
                    $digest = $existing[$id];
                    $digest->fill($values);
                    // A due time before the last schedule change is not sent late
                    if ($digest->isDirty(['frequency', 'weekday', 'hour', 'enabled'])) {
                        $digest->schedule_saved_at = Carbon::now();
                    }
                    $digest->save();
                    unset($kept[$id]);
                } else {
                    $user->digests()->create($values + ['schedule_saved_at' => now()]);
                }
            }
        });

        return response()->noContent();
    }

    /**
     * Replace the signed-in user's feed list with the given rows.
     */
    public function updateFeeds(Request $request, Quota $quota): Response
    {
        $tagsPerRow = [];
        $validator = Validator::make($request->all(), [
            'rows' => ['present', 'array', 'max:1000'],
            'rows.*' => ['array'],
            'rows.*.title' => ['required', 'string', 'max:250'],
            'rows.*.tags' => ['required', 'string', 'max:1000'],
            'rows.*.url' => ['required', 'string', 'max:250', 'regex:/^https?:\/\/\S+$/i'],
            'rows.*.site' => ['nullable', 'string', 'max:250', 'regex:/^https?:\/\/\S+$/i'],
            'rows.*.color' => ['nullable', 'string', 'max:50'],
            'rows.*.hidden' => ['nullable', 'boolean'],
        ], [
            'rows.*.url.regex' => 'The feed URL must start with http:// or https:// and contain no spaces.',
            'rows.*.site.regex' => 'The picture origin must start with http:// or https:// and contain no spaces.',
        ], [
            'rows.*.title' => 'title',
            'rows.*.tags' => 'tags',
            'rows.*.url' => 'feed URL',
            'rows.*.site' => 'picture origin',
        ]);

        $validator->after(function ($validator) use ($request, &$tagsPerRow) {
            $seenUrls = [];
            foreach ((array) $request->input('rows', []) as $i => $row) {
                $tags = $row['tags'] ?? null;
                if (is_string($tags) && trim($tags) !== '') {
                    $tagsPerRow[$i] = $this->parseTags($tags);
                    if ($tagsPerRow[$i] === null) {
                        $validator->errors()->add("rows.{$i}.tags", 'Tags cannot contain spaces or #. Separate several tags with commas.');
                    } elseif ($tagsPerRow[$i] === []) {
                        $validator->errors()->add("rows.{$i}.tags", 'The tags field is required.');
                    }
                }

                $color = $row['color'] ?? null;
                if (is_string($color) && $color !== '' && !$this->validCssColor($color)) {
                    $validator->errors()->add("rows.{$i}.color", 'The colour must be a valid CSS colour value.');
                }

                $url = $row['url'] ?? null;
                if (is_string($url) && $url !== '') {
                    if (isset($seenUrls[$url])) {
                        $validator->errors()->add("rows.{$i}.url", 'This feed is already listed.');
                    }
                    $seenUrls[$url] = true;
                }
            }
        });

        $rows = $validator->validate()['rows'];

        $user = $request->user();
        if (!$user instanceof User) {
            abort(401);
        }
        $quota->ensureCanSaveFeeds($user, count($rows));

        DB::transaction(function () use ($rows, $tagsPerRow, $user): void {
            $previousFeedIds = $user->feeds()->pluck('feed_id')->all();
            $feedIds = [];
            $user->feeds()->delete();

            foreach ($rows as $position => $row) {
                $feed = UserFeeds::findOrCreateFeed($row['url']);

                $user->feeds()->create([
                    'feed_id' => $feed->id,
                    'name' => $row['title'],
                    'color' => $row['color'] ?? '',
                    'tags' => $tagsPerRow[$position],
                    'hidden' => (bool) ($row['hidden'] ?? false),
                    'site' => $row['site'] ?? '',
                    'position' => $position,
                ]);
                $feedIds[] = $feed->id;
            }

            // A feed without followers is deleted after a grace period (rss:prune-unfollowed-feeds), unless followed again
            Feed::query()->whereIn('id', $feedIds)->whereNotNull('followers_lost_at')->update(['followers_lost_at' => null]);
            Feed::markUnfollowed(array_diff($previousFeedIds, $feedIds));
            $this->pruneDigestTags($user, array_merge(...array_values($tagsPerRow)));
        });

        return response()->noContent();
    }

    /**
     * Download the saved feed list as OPML 2.0. Consecutive feeds with the same first tag share a folder, so the
     * document keeps the saved order. All tags, the colour and the hidden flag go into attributes of an own
     * namespace, so a re-import into this application is lossless.
     */
    public function exportOpml(Request $request): Response
    {
        $user = $request->user();
        if (!$user instanceof User) {
            abort(401);
        }

        $folders = [];
        foreach ($user->feeds()->with('feed')->get() as $userFeed) {
            $folder = $userFeed->tags[0] ?? '';
            if ($folders === [] || $folders[array_key_last($folders)][0] !== $folder) {
                $folders[] = [$folder, []];
            }
            $folders[array_key_last($folders)][1][] = $userFeed;
        }

        $xml = new XMLWriter();
        $xml->openMemory();
        $xml->setIndent(true);
        $xml->startDocument('1.0', 'UTF-8');
        $xml->startElement('opml');
        $xml->writeAttribute('version', '2.0');
        $xml->writeAttribute('xmlns:rss', self::OPML_NAMESPACE);
        $xml->startElement('head');
        $xml->writeElement('title', config('app.name') . ' feeds');
        $xml->writeElement('dateCreated', now()->toRfc2822String());
        $xml->endElement();
        $xml->startElement('body');
        foreach ($folders as [$folder, $userFeeds]) {
            if ($folder !== '') {
                $xml->startElement('outline');
                $xml->writeAttribute('text', $folder);
                $xml->writeAttribute('title', $folder);
            }
            foreach ($userFeeds as $userFeed) {
                $xml->startElement('outline');
                $xml->writeAttribute('type', 'rss');
                $xml->writeAttribute('text', $userFeed->name);
                $xml->writeAttribute('title', $userFeed->name);
                $xml->writeAttribute('xmlUrl', $userFeed->feed->url);
                if ($userFeed->site !== '') {
                    $xml->writeAttribute('htmlUrl', $userFeed->site);
                }
                $xml->writeAttribute('category', implode(',', array_map(fn (string $tag) => '/' . $tag, $userFeed->tags)));
                $xml->writeAttribute('rss:tags', implode(',', $userFeed->tags));
                if ($userFeed->color !== '') {
                    $xml->writeAttribute('rss:color', $userFeed->color);
                }
                if ($userFeed->hidden) {
                    $xml->writeAttribute('rss:hidden', 'true');
                }
                $xml->endElement();
            }
            if ($folder !== '') {
                $xml->endElement();
            }
        }
        $xml->endElement();
        $xml->endElement();
        $xml->endDocument();

        $name = Str::slug((string) config('app.name')) . '-feeds-' . now()->format('Y-m-d') . '.opml';

        return response($xml->outputMemory(), 200, [
            'Content-Type' => 'text/x-opml; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $name . '"',
        ]);
    }

    /**
     * @return array{name: string, method: string, email: string|null, email_verified: bool, email_editable: bool, email_managed_by: string|null, author: array{author_name: string, author_linkedin: string, author_picture: string|null}|null}|null
     */
    protected function account(): ?array
    {
        $user = Auth::user();
        if (!$user instanceof User) {
            return null;
        }

        $oidcLabel = (string) config('rss_auth.oidc.button_label');

        return [
            'name' => $user->name,
            'method' => match ($user->auth_provider) {
                User::OIDC => $oidcLabel,
                User::EMAIL => 'Email link',
                default => 'Local account',
            },
            'email' => $user->email,
            'email_verified' => DigestRules::hasVerifiedEmail($user),
            // A new address needs a confirmation mail, so it can only be entered when mail is configured
            'email_editable' => (bool) config('mail.configured') && AccountEmailController::editable($user),
            'email_managed_by' => $user->auth_provider === User::OIDC ? $oidcLabel : null,
            // The byline's details, edited only by accounts that have newsletters or the favorites page
            'author' => AccountController::authorDetailsAvailable($user) ? AccountController::authorProps($user) : null,
            // Null until saved, so the menu suggests the browser's; every digest time is read in this zone
            'timezone' => (new AppSettings($user))->savedTimezone(),
            'timezones' => DateTimeZone::listIdentifiers(),
        ];
    }

    /**
     * A plan's card in the Plan menu: its copy, feed limit, features and prices.
     * @param array<string, string|null>|null $prices
     * @return array<string, mixed>
     */
    protected function planCard(Plan $plan, ?array $prices): array
    {
        return [
            'key' => $plan->name,
            'label' => Billing::planLabel($plan->name),
            'eyebrow' => $plan->eyebrow(),
            'tagline' => $plan->tagline(),
            'feeds_text' => $plan->feedsText(),
            'includes' => $plan->includes(),
            'features' => $plan->featureLabels(),
            'prices' => $prices,
            'recommended' => $plan->name === Plan::PRO,
        ];
    }

    /**
     * The Plan menu's values: the current plan and its usage, the subscription's dates, and the three plans.
     * @return array<string, mixed>
     */
    protected function plan(): array
    {
        $user = Auth::user();
        if (!$user instanceof User) {
            abort(401);
        }

        $plan = Entitlements::for($user);
        $subscription = $user->subscription()->first();
        $entitling = $subscription?->isEntitling() ?? false;
        $paddle = app(PaddleClient::class);
        $plans = [$this->planCard(Entitlements::plan(Plan::FREE), null)];
        foreach (Billing::PAID_PLANS as $paid) {
            $prices = [];
            foreach (Billing::INTERVALS as $interval) {
                $price = $paddle->price(Billing::priceId($paid, $interval));
                $prices[$interval] = $price === null ? null : $price['amount'] . ' ' . $price['currency'];
            }
            $plans[] = $this->planCard(Entitlements::plan($paid), $prices);
        }

        return [
            'current' => $plan->name,
            'label' => $plan->label(),
            'paid' => $plan->isPaid(),
            'usage' => [
                'feeds' => ['used' => $user->feeds()->count(), 'limit' => $plan->limit('feeds')],
                'starred' => ['used' => $user->starredPosts()->count(), 'limit' => $plan->limit('starred')],
                'shared' => ['used' => $user->sharedPosts()->count(), 'limit' => $plan->limit('shared')],
            ],
            // Only while it entitles a plan; dates as YYYY-MM-DD in UTC
            'subscription' => $entitling ? [
                'status' => $subscription->status,
                'interval' => Billing::intervalOfPrice($subscription->price_id),
                'renews_on' => $subscription->scheduled_cancel_at === null ? $subscription->current_period_ends_at?->format('Y-m-d') : null,
                'ends_on' => $subscription->scheduled_cancel_at?->format('Y-m-d'),
                // The plan the user is on once the subscription ended: a complimentary plan, else the free one
                'then_label' => Billing::planLabel(in_array($user->comp_plan, Billing::PAID_PLANS, true) ? $user->comp_plan : Plan::FREE),
            ] : null,
            'plans' => $plans,
            'email_verified' => DigestRules::hasVerifiedEmail($user),
            // The portal also shows the invoices of an ended subscription
            'can_manage' => $user->paddle_customer_id !== null && $subscription !== null,
        ];
    }

    /**
     * The note when the user's plan lacks the feature, else null.
     */
    protected function planNote(string $feature, string $note): ?string
    {
        $user = Auth::user();
        return $user instanceof User && !Entitlements::for($user)->has($feature) ? $note : null;
    }

    protected function feedLimit(): int
    {
        $user = Auth::user();
        return $user instanceof User ? Quota::limitFor($user, 'feeds') : 0;
    }

    /**
     * The Digest menu's values: the user's digests, the account time zone their times are read in, and what the
     * rows need to offer (tags, whether the summary and turning a digest on are possible).
     * @return array<string, mixed>
     */
    protected function digest(AppSettings $settings): array
    {
        $user = Auth::user();
        if (!$user instanceof User) {
            abort(401);
        }

        return [
            'digests' => $user->digests()->get()->map(fn (Digest $digest) => [
                'id' => $digest->id,
                'name' => $digest->name,
                'frequency' => $digest->frequency,
                'weekday' => $digest->weekday,
                'hour' => $digest->hour,
                'tags' => $digest->tags,
                'ai_summary' => $digest->ai_summary,
                'enabled' => $digest->enabled,
            ])->all(),
            'max' => Digest::MAX_PER_USER,
            // The account's time zone, in which the digest times are read
            'timezone' => $settings->timezone(),
            'available_tags' => $this->userTags(),
            'ai_ready' => $settings->hasAiProvider() && $this->planNote('ai', '') === null,
            // The upgrade note when the user's plan has no digest
            'upgrade' => $this->planNote('digest', Plan::digestMessage()),
            'email_verified' => DigestRules::hasVerifiedEmail($user),
        ];
    }

    /**
     * The Newsletter menu's values: the name and archive, the design and the recipients.
     * @return array<string, mixed>
     */
    protected function newsletterMenu(): array
    {
        $user = Auth::user();
        if (!$user instanceof User) {
            abort(401);
        }

        return [
            'profile' => NewsletterProfile::props($user),
            // What the menu needs to show the sender address and archive link from the ID and the typed name
            'addresses' => [
                'from_domain' => Newsletters::fromDomain(),
                'from_address' => (string) config('mail.from.address'),
                'archive_base' => rtrim((string) config('app.url'), '/') . '/newsletter/',
            ],
            'design' => NewsletterDesign::props($user),
            'design_limits' => NewsletterDesign::limits(),
            'recipients' => $user->newsletterRecipients()->orderBy('email')->get()->map(fn (NewsletterRecipient $recipient) => [
                'id' => $recipient->id,
                'email' => $recipient->email,
                'status' => $recipient->status,
                'invited_at' => $recipient->last_invited_at?->toIso8601String(),
                'confirmed_at' => $recipient->confirmed_at?->toIso8601String(),
                'unsubscribed_at' => $recipient->unsubscribed_at?->toIso8601String(),
                // 'owner' or 'signup', and for a sign-up the page it came from ('overview' or 'edition_<n>') and when
                'source' => $recipient->source,
                'consent_source' => $recipient->consent_source,
                'consented_at' => $recipient->consented_at?->toIso8601String(),
                // When a pending recipient can get the confirmation again; null when now
                'resend_at' => $recipient->status === NewsletterRecipient::PENDING && NewsletterRecipients::nextResendAt($recipient)?->isFuture()
                    ? NewsletterRecipients::nextResendAt($recipient)?->toIso8601String() : null,
            ])->all(),
            'max_recipients' => (int) config('newsletter.max_recipients'),
        ];
    }

    /**
     * The distinct tags of the signed-in user's feeds, in feed order.
     * @return string[]
     */
    protected function userTags(): array
    {
        $user = Auth::user();
        if (!$user instanceof User) {
            return [];
        }

        return DigestRules::tagsOf($user);
    }

    protected function customPrompt(Network $network, ?string $prompt): ?string
    {
        $prompt = trim((string) $prompt);
        return $prompt === '' || $prompt === $network->defaultPrompt() ? null : $prompt;
    }

    /**
     * A value per network, keyed by the network's value.
     * @param callable(Network): string $value
     * @return array<string, string>
     */
    protected function networkMap(callable $value): array
    {
        return array_combine(array_column(Network::cases(), 'value'), array_map($value, Network::cases()));
    }

    /**
     * The configured feeds as rows for the feeds editor.
     * @return array<int, array{title: string, tags: string, url: string, site: string, color: string, hidden: bool}>
     */
    protected function feedRows(): array
    {
        $user = Auth::user();
        if (!$user instanceof User) {
            return [];
        }

        return $user->feeds()->with('feed')->get()->map(fn (UserFeed $userFeed) => [
            'title' => $userFeed->name,
            'tags' => implode(', ', $userFeed->tags),
            'url' => $userFeed->feed->url,
            'site' => $userFeed->site,
            'color' => $userFeed->color,
            'hidden' => $userFeed->hidden,
        ])->all();
    }

    /**
     * Take tags that no feed has any more out of the user's digests. A digest that had tags and has none left is
     * switched off, since it would otherwise start listing all feeds.
     * @param string[] $remainingTags
     */
    protected function pruneDigestTags(User $user, array $remainingTags): void
    {
        foreach ($user->digests()->get() as $digest) {
            $tags = array_values(array_intersect($digest->tags, $remainingTags));
            if ($tags === $digest->tags) {
                continue;
            }
            $digest->tags = $tags;
            if ($tags === [] && $digest->enabled) {
                $digest->enabled = false;
                $digest->schedule_saved_at = Carbon::now();
            }
            $digest->save();
        }
    }

    /**
     * Split comma-separated tags. Returns null when a tag contains whitespace or '#'.
     * @return string[]|null
     */
    protected function parseTags(string $input): ?array
    {
        $tags = [];
        foreach (explode(',', $input) as $tag) {
            $tag = trim($tag);
            if (str_starts_with($tag, '#')) {
                $tag = substr($tag, 1);
            }
            if ($tag === '') {
                continue;
            }
            if (preg_match('/[\s#]/', $tag)) {
                return null;
            }
            $tags[] = $tag;
        }

        return $tags;
    }

    protected function validCssColor(string $color): bool
    {
        $color = strtolower(trim($color));
        if (preg_match('/^#(?:[0-9a-f]{3,4}|[0-9a-f]{6}|[0-9a-f]{8})$/', $color)) {
            return true;
        }

        if (str_contains(self::CSS_NAMED_COLORS, " {$color} ")) {
            return true;
        }

        // CSS colour functions accept several comma- and space-separated numeric syntaxes.
        return (bool) preg_match('/^(?:rgba?|hsla?|hwb|lab|lch|oklab|oklch)\([0-9+\-.,%\/\s]+\)$/', $color)
            || (bool) preg_match('/^color\([a-z][a-z0-9-]*\s+[0-9+\-.,%\/\s]+\)$/', $color);
    }
}
