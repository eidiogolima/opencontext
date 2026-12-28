@extends('oauth.layout')
@section('title', __('Authorize access'))
@section('content')
    <h1>{{ __('Authorize access') }}</h1>
    <p>{!! __(':client wants to search and read your context bases.', ['client' => '<strong>'.e($client->name).'</strong>']) !!}</p>
    <p class="muted">{{ __('It will be redirected to :host. It cannot edit or delete anything.', ['host' => $host]) }}</p>
    <p class="muted">{{ __('Signed in as :email', ['email' => $email]) }}</p>
    <form method="POST" action="{{ route('oauth.authorize.decision') }}">
        @csrf
        @foreach ($params as $name => $value)
            <input type="hidden" name="{{ $name }}" value="{{ $value }}">
        @endforeach
        <div class="row">
            <button type="submit" name="decision" value="deny">{{ __('Deny') }}</button>
            <button type="submit" name="decision" value="approve" class="primary">{{ __('Allow') }}</button>
        </div>
    </form>
@endsection
