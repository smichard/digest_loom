@extends('mail.layout-text')

@section('content')
@if ($summary !== null)
{{ $summary }}

@endif
@foreach ($items as $item)
{{ $item['title'] }}
{{ $item['feed'] }} · {{ $item['date'] }}
@if ($item['url'] !== null)
{{ $item['url'] }}
@endif
@if ($item['description'] !== '')
{{ $item['description'] }}
@endif

@endforeach
@if ($more > 0)
and {{ $more }} more: {{ $appUrl }}

@endif
Open {{ config('app.name') }}: {{ $appUrl }}
@endsection

@section('reason')
You're getting this email because you turned on the {{ $frequency }} digest. Change it in the Digest menu: {{ $settingsUrl }}
Unsubscribe: {{ $unsubscribeUrl }}
@endsection
