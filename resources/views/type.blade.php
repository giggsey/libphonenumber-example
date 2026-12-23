{{--
    Formatting a number while it is being typed.

    $input      An App\Demo\TypeInput
    $regions    An App\Demo\Regions
    $result     An App\Demo\TypeResult, or null
--}}
@extends('layout')

@use('App\Demo\TypeInput')
@use('App\Library')
@use('function App\View\result_url')

@php
    $callingCodes = $regions->callingCodes();

    // Each shows something different about how the formatter follows along
    $examples = [
        ['01174960123', 'GB', 'A national number, grouped as its digits arrive'],
        ['6502530000', 'US', 'One whose layout changes twice on the way'],
        ['+441174960123', '', 'An international number, with no region to go by'],
        ['011441174960123', 'US', 'Dialled abroad from the United States'],
        ['07400123456', 'GB', 'A mobile, which is grouped differently'],
        ['1800FLOWERS', 'US', 'Letters, at which the formatter gives up'],
        ['0117 496-0123', 'GB', 'Typed with punctuation, which it leaves as it is'],
    ];
@endphp

@section('content')
<div @class(['page', 'has-result' => $result !== null])>
    <h1>Format a number as it is typed</h1>
@if ($result === null)
    <p class="lead">
        <code>AsYouTypeFormatter</code> is for a phone number field: hand it each key as it is pressed, and it
        hands back what the field should show.
    </p>
@endif

    <form class="lookup" method="get" action="/as-you-type">
        <div class="field field-main">
            <label for="phonenumber">Keys pressed</label>
            <input id="phonenumber" name="phonenumber" type="text" value="{{ $input->number }}" required
                   autocomplete="off" autocapitalize="off" autocorrect="off" spellcheck="false"
                   maxlength="{{ TypeInput::MAX_LENGTH }}" placeholder="01174960123"@if ($input->number === '') autofocus @endif>
        </div>
        <div class="field field-region">
            <label for="country">Typed in</label>
            <select id="country" name="country" data-suggest-region>
                <option value="">Nowhere in particular</option>
@foreach ($regions->all() as $code => $name)
                <option value="{{ $code }}" @selected($code === $input->region)>{{ $name }} ({{ $code }}) +{{ $callingCodes[$code] }}</option>
@endforeach
            </select>
        </div>
        <div class="field field-submit">
            <button type="submit">Type it</button>
        </div>
        <input type="hidden" name="v" value="{{ $libraryVersion }}">
    </form>

@if ($result === null)
    <section class="examples" aria-labelledby="examples-heading">
        <h2 id="examples-heading">Things to try</h2>
        <ul class="directory">
@foreach ($examples as [$number, $region, $description])
            <li>
                <a href="{{ result_url('type', ['phonenumber' => $number, 'country' => $region]) }}" rel="nofollow">
                    <span class="entry-name">{{ $description }}</span>
                    <span class="entry-leader" aria-hidden="true"></span>
                    <span class="entry-number">{{ $number }}@if ($region !== '') <span class="region-code">{{ $region }}</span>@endif</span>
                </a>
            </li>
@endforeach
        </ul>
    </section>
@else
    <section class="summary" aria-labelledby="summary-heading">
        <h2 id="summary-heading" class="visually-hidden">Result</h2>
        <p class="summary-number">{{ $result->formatted }}</p>
        <p class="summary-explanation">
            What the field shows once the last key has been pressed. The formatter only lays the digits out. Whether
            they make a number is for
            <a href="{{ result_url('parse', ['phonenumber' => $input->number, 'country' => $input->region ?? '']) }}">parsing</a>
            to say.
        </p>
    </section>

    <section class="report" id="{{ $result->keys->id }}">
        <header class="report-header">
            <h2>{{ $result->keys->title }}</h2>
            <p class="report-class"><a href="{{ Library::docsUrl('AsYouTypeFormatter') }}">AsYouTypeFormatter</a></p>
            <p class="report-note">
                One formatter follows one number from its first key to its last. <code>clear()</code> makes it
                ready for the next.
            </p>
        </header>
        <div class="report-body">
            <pre class="code"><code>@include('partials.code', ['source' => $result->code])</code></pre>
@include('partials.calls', ['section' => $result->keys])
        </div>
    </section>
@endif
</div>
@endsection
