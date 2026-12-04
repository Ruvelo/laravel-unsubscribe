@props(['topic' => null, 'to' => null])

{{--
    For email templates: <x-unsubscribe::footer topic="newsletter" />
    The links are made for whoever the email goes to, as it is sent.
--}}
@php($key = $topic ?? \Ruvelo\Unsubscribe\Unsubscribe::defaultTopic())
@php($definition = \Ruvelo\Unsubscribe\Unsubscribe::topic($key))
<p {{ $attributes->merge(['style' => 'margin: 24px 0 0; font-size: 12px; line-height: 1.5; color: #74748b; text-align: center;']) }}>
    @unless ($definition->required)
        {{ __('unsubscribe::messages.footer_text', ['topic' => $definition->label()]) }}<br>
        <a href="{{ unsubscribe_url($key, $to) }}" style="color: #74748b; text-decoration: underline;">{{ __('unsubscribe::messages.footer_unsubscribe') }}</a> ·
    @endunless
    <a href="{{ unsubscribe_preferences_url($to) }}" style="color: #74748b; text-decoration: underline;">{{ __('unsubscribe::messages.footer_preferences') }}</a>
</p>
