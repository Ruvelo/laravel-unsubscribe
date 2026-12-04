@extends('unsubscribe::layout')

@php($app = (string) config('app.name'))

@section('title', $topic ? __('unsubscribe::messages.confirm_title', ['topic' => $topic->label()]) : __('unsubscribe::messages.confirm_all_title'))

@section('content')
<div class="unsub-card">
    @if ($topic)
        <h1>{{ __('unsubscribe::messages.confirm_title', ['topic' => $topic->label()]) }}</h1>
        <p>{{ __('unsubscribe::messages.confirm_text', ['topic' => $topic->label(), 'app' => $app]) }}</p>
    @else
        <h1>{{ __('unsubscribe::messages.confirm_all_title') }}</h1>
        <p>{{ __('unsubscribe::messages.confirm_all_text', ['app' => $app]) }}</p>
    @endif

    <form method="post" action="{{ $action }}" class="unsub-actions">
        <button type="submit" class="unsub-btn">{{ $topic ? __('unsubscribe::messages.unsubscribe') : __('unsubscribe::messages.unsubscribe_all') }}</button>
    </form>
</div>
@endsection
