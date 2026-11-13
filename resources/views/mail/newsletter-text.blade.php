{{-- Plain-text part of a newsletter edition. Output is not HTML-escaped: a text part shows entities literally --}}
{!! $date !!}
@if ($onlineUrl !== null)
View online: {!! $onlineUrl !!}
@endif

{!! $template['title'] !!}

@if ($author !== null)
@if ($author['name'] !== null)
By {!! $author['name'] !!}
@endif
@if ($author['linkedin'] !== null)
LinkedIn: {!! $author['linkedin'] !!}
@endif

@endif
@foreach ($header as $paragraph)
{!! $paragraph !!}

@endforeach
@foreach ($paragraphs as $paragraph)
{!! $paragraph !!}

@endforeach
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
--
@foreach ($footer as $paragraph)
{!! $paragraph !!}

@endforeach
Unsubscribe: {!! $unsubscribeUrl !!}

--
{{ App\Mail\AccountMail::FOOTER_ADDRESS }}
© {{ date('Y') }} Digest Loom
https://digestloom.app
