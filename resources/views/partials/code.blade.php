{{--
    A piece of PHP source, with its parts marked so that the stylesheet can tell them apart: what
    is called, what is passed in, and the scaffolding in between.

    Every line here ends in a Blade tag, because the line break after one is not printed: the code
    has to come out exactly as it is written.

    $source    The code, which must not begin with whitespace: Blade trims the start of what a
               template prints
--}}
@use('function App\View\code_tokens')
@foreach (code_tokens($source) as [$kind, $text])
@if ($kind !== null)
<span class="tok-{{ $kind }}">{{ $text }}</span>@else
{{ $text }}@endif
@endforeach
