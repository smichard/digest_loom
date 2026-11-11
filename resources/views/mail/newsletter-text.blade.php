{{-- Plain-text part of a newsletter edition. Output is not HTML-escaped: a text part shows entities literally --}}
{!! $template['title'] !!}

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
@if ($item['links'] !== [])
Links:
@foreach ($item['links'] as $link)
- {!! str_replace(["\r", "\n"], ' ', \App\Posts\CustomLinks::displayLabel($link['url'], $link['label'])) !!}: {!! $link['url'] !!}
@endforeach
@endif

@endforeach
--
@foreach ($footer as $paragraph)
{!! $paragraph !!}

@endforeach
Unsubscribe: {!! $unsubscribeUrl !!}
