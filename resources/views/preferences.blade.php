@extends('unsubscribe::layout')

@php($app = (string) config('app.name'))
@php($hasRequired = collect($topics)->contains(fn ($topic) => $topic->required))

@section('title', __('unsubscribe::messages.preferences_title'))

@section('content')
@if ($status)
    <p class="unsub-status" role="status">{{ $status }}</p>
@endif

<div class="unsub-card">
    <h1>{{ __('unsubscribe::messages.preferences_title') }}</h1>
    <p>{{ __('unsubscribe::messages.preferences_text', ['app' => $app]) }}</p>

    @if ($all)
        <form method="post" action="{{ $action }}">
            <p class="unsub-status">{{ __('unsubscribe::messages.all_notice') }}</p>
            <input type="hidden" name="action" value="resubscribe">
            <button type="submit" class="unsub-btn unsub-btn--quiet">{{ __('unsubscribe::messages.resubscribe_all') }}</button>
        </form>
    @endif

    @if ($topics === [])
        <p>{{ __('unsubscribe::messages.preferences_empty') }}</p>
    @else
        <form method="post" action="{{ $action }}">
            <input type="hidden" name="action" value="save">
            <fieldset class="unsub-topics">
                <legend>{{ __('unsubscribe::messages.topics_legend') }}</legend>
                @foreach ($topics as $key => $topic)
                    <label class="unsub-topic" for="unsub-topic-{{ $loop->index }}">
                        <span>
                            <span class="unsub-topic-label">
                                {{ $topic->label() }}
                                @if ($topic->required)
                                    <span class="unsub-chip">{{ __('unsubscribe::messages.always_on') }}</span>
                                @endif
                            </span>
                            @if ($topic->description() !== null)
                                <span class="unsub-topic-desc" id="unsub-topic-{{ $loop->index }}-desc">{{ $topic->description() }}</span>
                            @endif
                        </span>
                        <span class="unsub-switch">
                            <input type="checkbox" role="switch" id="unsub-topic-{{ $loop->index }}"
                                   name="topics[{{ $key }}]" value="1"
                                   @if ($topic->description() !== null) aria-describedby="unsub-topic-{{ $loop->index }}-desc" @endif
                                   @checked($subscribed[$key] ?? true) @disabled($topic->required)>
                        </span>
                    </label>
                @endforeach
            </fieldset>

            @if ($hasRequired)
                <p class="unsub-note">{{ __('unsubscribe::messages.required_note') }}</p>
            @endif

            <div class="unsub-actions">
                <button type="submit" class="unsub-btn">{{ __('unsubscribe::messages.save') }}</button>
            </div>
        </form>
    @endif
</div>

@unless ($all)
    <section class="unsub-card unsub-all" aria-labelledby="unsub-all-title">
        <h2 id="unsub-all-title">{{ __('unsubscribe::messages.all_title') }}</h2>
        <p>{{ __('unsubscribe::messages.all_text') }}</p>
        <form method="post" action="{{ $action }}">
            <input type="hidden" name="action" value="all">
            <button type="submit" class="unsub-btn unsub-btn--danger">{{ __('unsubscribe::messages.unsubscribe_all') }}</button>
        </form>
    </section>
@endunless
@endsection
