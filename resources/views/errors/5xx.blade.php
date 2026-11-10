{{-- For a status without its own page, so it gets the CSP-safe layout instead of Symfony's page with a <style> block --}}
@extends('errors::minimal')

@section('title', __(\Symfony\Component\HttpFoundation\Response::$statusTexts[$exception->getStatusCode()] ?? 'Error'))
@section('code', $exception->getStatusCode())
@section('message', __(\Symfony\Component\HttpFoundation\Response::$statusTexts[$exception->getStatusCode()] ?? 'Error'))
