{{-- The sign-up block of the overview page. It posts to the page's own address and works without a script. The
     honeypot is a field a person never sees or reaches by keyboard; the token says when the form was served --}}
@php($failed = $signup['message'] !== null && !$signup['success'])
@if ($signup['message'] !== null)
    <p id="signup-message" role="{{ $failed ? 'alert' : 'status' }}" class="mt-3 rounded-sm border px-3 py-2 {{ $failed ? 'border-red-300 bg-red-50 text-red-800 dark:border-red-800 dark:bg-red-950 dark:text-red-200' : 'border-green-300 bg-green-50 text-green-800 dark:border-green-800 dark:bg-green-950 dark:text-green-200' }}">{{ $signup['message'] }}</p>
@endif
    <form method="post" action="{{ $overview }}#subscribe" class="mt-3" @if ($failed) aria-describedby="signup-message" @endif>
        <label for="signup-email" class="block font-bold">Email address</label>
        <div class="mt-1 flex flex-wrap gap-2">
            <input id="signup-email" name="email" type="email" required maxlength="254" autocomplete="email" value="{{ $signup['email'] }}"
                   class="min-w-0 flex-1 rounded-sm border border-gray-300 bg-white px-3 py-2 dark:border-dark-line dark:bg-dark-surface focus-visible:outline-2 focus-visible:outline-offset-2">
            <button type="submit" class="rounded-sm border-2 border-gray-800 px-4 py-2 font-bold text-gray-800 hover:bg-gray-100 dark:border-gray-300 dark:text-gray-200 dark:hover:bg-dark-raised focus-visible:outline-2 focus-visible:outline-offset-2">Subscribe</button>
        </div>
        <div class="absolute -left-[9999px] h-0 w-0 overflow-hidden" aria-hidden="true">
            <label for="signup-website">Leave this field empty</label>
            <input id="signup-website" name="website" type="text" tabindex="-1" autocomplete="off" value="">
        </div>
        <input type="hidden" name="token" value="{{ $signup['token'] }}">
        <input type="hidden" name="source" value="{{ $signup['source'] }}">
        <p class="mt-2 text-sm text-gray-600 dark:text-gray-400">We use your address only to send you this newsletter. You confirm by email first and can unsubscribe in every edition.@if ($privacyUrl !== null) <a href="{{ $privacyUrl }}" rel="noopener" class="underline hover:no-underline">Privacy policy</a>@endif</p>
    </form>
