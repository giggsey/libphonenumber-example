{{--
    Finding the phone numbers in a piece of text.

    $input        An App\Demo\FindInput
    $regions      An App\Demo\Regions
    $result       An App\Demo\FindResult, or null
--}}
@extends('layout')

@use('App\Demo\FindDemo')
@use('App\Demo\FindInput')
@use('App\Library')
@use('function App\View\result_url')

@php
    $callingCodes = $regions->callingCodes();

    $leniencies = [
        'POSSIBLE' => 'Possible: the right length for a number, even if no such number exists',
        'VALID' => 'Valid: a number that exists in its region’s numbering plan',
        'STRICT_GROUPING' => 'Strict grouping: valid, with its digits grouped in a way the region uses',
        'EXACT_GROUPING' => 'Exact grouping: valid, and grouped exactly as the library would format it',
    ];

    $message = "Ring the Bristol office on 0117 496 0123 (or +44 7400 123456 out of hours) before 17:30 on 2026-01-15.\n"
        . 'Our New York desk is on +1 212-555-0123 ext. 42, and the order number is 1234567.';

    $groupings = 'Is it 0117 4960123, 01174960123, 0117 496 0123, 011 7496 0123, 0117-496-0123 or 0 1 1 7 4 9 6 0 1 2 3?';

    // Each shows what one level of leniency does
    $examples = [
        ['VALID', $message, 'A message with three numbers, a time, a date and an order number'],
        ['POSSIBLE', $message, 'The same message, where the date and order number now pass for numbers'],
        ['VALID', $groupings, 'One number, with its digits grouped six different ways'],
        ['STRICT_GROUPING', $groupings, 'The same six, keeping those grouped the way the region does'],
        ['EXACT_GROUPING', $groupings, 'The same six, keeping only those grouped exactly right'],
    ];
@endphp

@section('content')
<div @class(['page', 'has-result' => $result !== null])>
    <h1>Find phone numbers in text</h1>
@if ($result === null)
    <p class="lead">
        <code>PhoneNumberUtil::findNumbers()</code> picks the phone numbers out of a piece of text and leaves the
        dates, times and order numbers alone.
    </p>
@endif

    <form class="lookup lookup-text" method="get" action="/find">
        <div class="field field-main">
            <label for="text">Text</label>
            <textarea id="text" name="text" rows="5" maxlength="{{ FindInput::MAX_LENGTH }}" required
                      spellcheck="false" aria-describedby="text-hint"@if ($input->text === '') autofocus @endif>{{ $input->text }}</textarea>
@if ($input->isTooLong())
            <p class="hint hint-error" id="text-hint" role="alert">
                That is too long for the demo: it searches up to {{ FindInput::MAX_LENGTH }} characters at a time.
            </p>
@else
            <p class="hint" id="text-hint">Up to {{ FindInput::MAX_LENGTH }} characters.</p>
@endif
        </div>
        <div class="field field-region">
            <label for="country">Default region</label>
            <select id="country" name="country" data-suggest-region>
                <option value="">None, only find numbers with a country code</option>
@foreach ($regions->all() as $code => $name)
                <option value="{{ $code }}" @selected($code === $input->defaultRegion)>{{ $name }} ({{ $code }}) +{{ $callingCodes[$code] }}</option>
@endforeach
            </select>
        </div>
        <div class="field field-leniency">
            <label for="leniency">Leniency</label>
            <select id="leniency" name="leniency">
@foreach ($leniencies as $leniency => $description)
                <option value="{{ $leniency }}" @selected($leniency === $input->leniency)>{{ $description }}</option>
@endforeach
            </select>
        </div>
        <div class="field field-submit">
            <button type="submit">Find numbers</button>
        </div>
        <input type="hidden" name="v" value="{{ $libraryVersion }}">
    </form>

@if ($result === null)
    <section class="examples" aria-labelledby="examples-heading">
        <h2 id="examples-heading">Things to try</h2>
        <ul class="directory directory-single">
@foreach ($examples as [$leniency, $text, $description])
            <li>
                <a href="{{ result_url('find', ['text' => $text, 'country' => 'GB', 'leniency' => $leniency === FindInput::DEFAULT_LENIENCY ? '' : $leniency]) }}" rel="nofollow">
                    <span class="entry-name">{{ $description }}</span>
                    <span class="entry-leader" aria-hidden="true"></span>
                    <span class="entry-number">{{ $leniency }}</span>
                </a>
            </li>
@endforeach
        </ul>
    </section>
@else
@php
    $count = count($result->matches);
@endphp
    <section class="summary" aria-labelledby="summary-heading">
        <h2 id="summary-heading" class="visually-hidden">Result</h2>
        <p class="verdict verdict-{{ $count === 0 ? 'impossible' : 'valid' }}">
            <span class="verdict-label">{{ $count === 0 ? 'No phone numbers found' : ($count === 1 ? '1 phone number found' : $count . ' phone numbers found') }}</span>
        </p>
@if ($count === 0)
        <p class="summary-explanation">
@if ($input->defaultRegion === null)
            Without a default region only numbers written with a country code, such as +44 117 496 0123, can be
            recognised. Pick the region the text was written in to find national numbers too.
@else
            Nothing in the text is a number that could be dialled from {{ $regions->name($input->defaultRegion) }}
            at this leniency.
@endif
        </p>
@else
        <p class="found-text">@foreach ($result->fragments() as $fragment)
@if ($fragment['match'] === null)
{{ $fragment['text'] }}@else
<mark><a href="#match-{{ $fragment['match'] + 1 }}">{{ $fragment['text'] }}</a></mark>@endif
@endforeach
</p>
@endif
@if ($result->truncated)
        <p class="summary-explanation">The demo stops at {{ FindDemo::MAX_MATCHES }} numbers. The library itself keeps going.</p>
@endif
    </section>

    <section class="report" id="finding">
        <header class="report-header">
            <h2>Finding</h2>
            <p class="report-class"><a href="{{ Library::docsUrl('PhoneNumberMatcher') }}">PhoneNumberMatcher</a></p>
            <p class="report-note">
                <code>findNumbers()</code> returns an iterator of <code>PhoneNumberMatch</code> objects, each with
                the number and where in the text it was found.
            </p>
        </header>
        <div class="report-body">
            <pre class="code code-wrap"><code>@include('partials.code', ['source' => $result->code])</code></pre>
@if ($count > 0)
            <table class="matches">
                <thead>
                    <tr>
                        <th scope="col"><code>rawString()</code></th>
                        <th scope="col"><code>start()</code></th>
                        <th scope="col"><code>end()</code></th>
                        <th scope="col"><code>number()</code></th>
                        <th scope="col">Type</th>
                        <th scope="col">Region</th>
                    </tr>
                </thead>
                <tbody>
@foreach ($result->matches as $match)
                    <tr id="match-{{ $loop->iteration }}">
                        <th scope="row">@include('partials.value', ['value' => $match->rawString])</th>
                        <td data-label="start()">@include('partials.value', ['value' => $match->start])</td>
                        <td data-label="end()">@include('partials.value', ['value' => $match->end])</td>
                        <td data-label="number()"><a class="val val-number" href="{{ result_url('parse', ['phonenumber' => $match->e164]) }}">{{ $match->international }}</a></td>
                        <td data-label="Type">@include('partials.value', ['value' => $match->type])</td>
                        <td data-label="Region">@if ($match->regionCode === null)@include('partials.value', ['value' => null])@else<span class="region-code">{{ $match->regionCode }}</span> {{ $regions->name($match->regionCode) }}@endif</td>
                    </tr>
@endforeach
                </tbody>
            </table>
@endif
        </div>
    </section>
@endif
</div>
@endsection
