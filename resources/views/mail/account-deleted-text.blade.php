@extends('mail.layout-text')

@section('content')
Your account {{ $name }} was deleted, with its feeds list, starred posts, share list and settings. This can't be undone.

If you didn't delete it, contact the operator of this site.
@endsection

@section('reason', "You're getting this email because this was the email address of your account at " . config('app.name') . '.')
