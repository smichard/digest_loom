{{-- The footer of the public pages: the logo, the tagline, a rule and the copyright line. $wide spans it the full
     page width, as the grid layout of the favorites page does --}}
<footer class="mt-16 bg-page">
    <div class="mx-auto {{ ($wide ?? false) ? 'max-w-none' : 'max-w-5xl' }} px-4 py-10">
        @include('newsletter.partials.logo', ['size' => 'size-9'])
        <p class="mt-2 font-heading italic text-muted">Curate what matters.</p>
        <p class="mt-8 border-t border-line pt-6 text-sm text-muted">&copy; {{ date('Y') }} Digest Loom. All rights reserved.</p>
    </div>
</footer>
