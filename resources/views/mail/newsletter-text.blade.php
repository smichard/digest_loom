{{-- Plain-text part of a newsletter edition, with the design's blocks in their order (the header image has no text).
     Output is not HTML-escaped: a text part shows entities literally --}}
{!! $date !!}
@if ($onlineUrl !== null)
View online: {!! $onlineUrl !!}
@endif

@foreach ($blocks as $block)
@if ($block === 'title')
{!! $title !!}

@if ($author !== null)
@if ($author['name'] !== null)
By {!! $author['name'] !!}
@endif
@if ($author['linkedin'] !== null)
LinkedIn: {!! $author['linkedin'] !!}
@endif

@endif
@foreach ($tagline as $paragraph)
{!! $paragraph !!}

@endforeach
@elseif ($block === 'body')
@foreach ($paragraphs as $paragraph)
{!! $paragraph !!}

@endforeach
@elseif ($block === 'links')
@foreach ($items as $item)
{!! $item['title'] !!}
@if ($item['feed_name'] !== '')
{!! $item['feed_name'] !!}
@endif
@if ($item['url'] !== null)
{!! $item['url'] !!}
@endif
@if ($item['description'] !== '')
{!! $item['description'] !!}
@endif

@endforeach
@elseif ($block === 'closing')
@foreach ($closing as $paragraph)
{!! $paragraph !!}

@endforeach
@elseif ($block === 'footer')
@foreach ($footer as $paragraph)
{!! $paragraph !!}

@endforeach
@endif
@endforeach
--
Unsubscribe: {!! $unsubscribeUrl !!}

--
{{ App\Mail\AccountMail::FOOTER_ADDRESS }}
© {{ date('Y') }} Digest Loom
https://digestloom.app
