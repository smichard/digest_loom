@extends('mail.layout-text')

@section('content')
The email address of your account is now {{ $newEmail }}. Account email goes to that address from now on.

If you didn't make this change, contact the operator of this site.
@endsection

@section('reason', "You're getting this email because this was the email address of your account at " . config('app.name') . '.')
