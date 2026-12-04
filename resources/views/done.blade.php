@extends('unsubscribe::layout')

@php($app = (string) config('app.name'))

@section('title', __('unsubscribe::messages.done_title'))

@section('content')
<div class="unsub-card" role="status">
    <h1>{{ __('unsubscribe::messages.done_title') }}</h1>
    <p>
        @if ($topic)
            {{ __('unsubscribe::messages.done_text', ['topic' => $topic->label(), 'app' => $app]) }}
        @else
            {{ __('unsubscribe::messages.done_all_text', ['app' => $app]) }}
        @endif
    </p>

    <div class="unsub-actions">
        <form method="post" action="{{ $preferencesUrl }}">
            <input type="hidden" name="action" value="resubscribe">
            @if ($topic)
                <input type="hidden" name="topic" value="{{ $topic->key }}">
            @endif
            <button type="submit" class="unsub-btn unsub-btn--quiet">{{ __('unsubscribe::messages.undo') }}</button>
        </form>
        <a href="{{ $preferencesUrl }}">{{ __('unsubscribe::messages.manage') }}</a>
    </div>
</div>
@endsection
