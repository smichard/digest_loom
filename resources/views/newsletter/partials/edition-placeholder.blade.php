{{-- A gallery card's image when its edition has no picture: the brand mark on the soft accent --}}
<span class="flex aspect-[3/2] w-full items-center justify-center bg-accent-soft" aria-hidden="true">
    <span class="size-14 opacity-70 [&>svg]:size-full dark:hidden">{!! file_get_contents(resource_path('images/brand/logos/digest-loom-icon-light.svg')) !!}</span>
    <span class="hidden size-14 opacity-70 [&>svg]:size-full dark:block">{!! file_get_contents(resource_path('images/brand/logos/digest-loom-icon-dark.svg')) !!}</span>
</span>
