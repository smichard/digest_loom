@extends('mail.layout')

@section('content')
<p style="margin: 0 0 16px;">The email address of your account is now <strong>{{ $newEmail }}</strong>. Account email goes to that address from now on.</p>
<p style="margin: 0;">If you didn't make this change, contact the operator of this site.</p>
@endsection

@section('reason', "You're getting this email because this was the email address of your account at " . config('app.name') . '.')
