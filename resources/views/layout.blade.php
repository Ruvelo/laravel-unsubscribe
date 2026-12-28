{{--
    Every page extends this. Without a layout of yours (UNSUBSCRIBE_LAYOUT or
    RUVELO_LAYOUT) the pages stand on their own; with one, they sit inside
    that layout's `section`, under your header, in your colours.
--}}
@if ($unsubLayout = config('unsubscribe.layout.view'))
    @if ($unsubHead = config('unsubscribe.layout.head_section'))
        @section($unsubHead)
            {!! View::yieldContent($unsubHead) !!}
            @include('unsubscribe::partials.styles', ['embedded' => true])
        @overwrite
    @endif
    {{-- The page's own `content` is printed in this frame first, so your section may be called `content` too. --}}
    @section(config('unsubscribe.layout.section', 'content'))
        <div class="ruvelo-unsubscribe ruvelo-unsubscribe--embedded">
            @unless ($unsubHead)
                @include('unsubscribe::partials.styles', ['embedded' => true])
            @endunless
            @include('unsubscribe::partials.chrome', ['embedded' => true])
        </div>
    @overwrite
@endif
@extends($unsubLayout ?: 'unsubscribe::standalone')
