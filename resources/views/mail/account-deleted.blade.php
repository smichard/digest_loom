@extends('mail.layout')

@section('content')
<p style="margin: 0 0 16px;">Your account <strong>{{ $name }}</strong> was deleted, with its feeds list, starred posts, share list and settings. This can't be undone.</p>
<p style="margin: 0;">If you didn't delete it, contact the operator of this site.</p>
@endsection

@section('reason', "You're getting this email because this was the email address of your account at " . config('app.name') . '.')
