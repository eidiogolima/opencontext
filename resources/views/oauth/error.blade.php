@extends('oauth.layout')
@section('title', __('Authorize access'))
@section('content')
    <h1>{{ __('Authorize access') }}</h1>
    <p>{{ $message }}</p>
@endsection
