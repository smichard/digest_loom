{{-- The brand header of the public pages: the logo at the left, the theme switch and "Get started" at the right.
     $wide spans it the full page width, as the grid layout of the favorites page does --}}
<header class="border-b border-line bg-page">
    <div class="mx-auto flex {{ ($wide ?? false) ? 'max-w-none' : 'max-w-5xl' }} items-center justify-between gap-3 px-4 py-3">
        <a href="https://digestloom.app" class="rounded-button focus-visible:outline-2 focus-visible:outline-offset-2">@include('newsletter.partials.logo', ['size' => 'size-9', 'wordmark' => 'max-[359px]:hidden'])</a>
        <div class="flex items-center gap-2">
            @include('newsletter.partials.theme-toggle')
            <a href="https://digestloom.app" class="ui-button-primary whitespace-nowrap px-3 text-sm sm:px-4 sm:text-base">Get started <span aria-hidden="true">&nearr;</span></a>
        </div>
    </div>
</header>
