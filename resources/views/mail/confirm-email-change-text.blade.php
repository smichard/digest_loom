@extends('mail.layout-text')

@section('content')
Confirm {{ $email }} as the email address of your account:

{{ $url }}

Open the link while you are signed in. It works once and expires in 24 hours. Until then your account keeps its current email.

If you didn't ask for this, ignore this email.
@endsection

@section('reason', "You're getting this email because this address was entered in the Account menu of " . config('app.name') . '.')
