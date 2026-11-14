{{-- The brand mark and live-text wordmark. Both icon variants of the kit are inlined, the dark: variant shows one, so the
     first paint and a forced theme are right without a script. $size is the mark's Tailwind size class, $wordmark adds classes to the wordmark --}}
<span class="inline-flex items-center gap-2 sm:gap-3">
    <span class="{{ $size ?? 'size-10' }} shrink-0 [&>svg]:size-full dark:hidden" role="img" aria-label="Digest Loom">{!! file_get_contents(resource_path('images/brand/logos/digest-loom-icon-light.svg')) !!}</span>
    <span class="{{ $size ?? 'size-10' }} hidden shrink-0 [&>svg]:size-full dark:block" aria-hidden="true">{!! file_get_contents(resource_path('images/brand/logos/digest-loom-icon-dark.svg')) !!}</span>
    <span class="whitespace-nowrap font-heading text-lg font-bold sm:text-xl {{ $wordmark ?? '' }}" aria-hidden="true">digest <span class="text-accent-text">loom</span></span>
</span>
