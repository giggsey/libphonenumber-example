{{--
    Telling whether two differently written numbers are the same number.

    $input        An App\Demo\CompareInput
    $result       An App\Demo\CompareResult, or null
--}}
@extends('layout')

@use('App\Demo\CompareResult')
@use('libphonenumber\MatchType')
@use('function App\View\result_url')

@php
    $examples = [
        ['+44 117 496 0123', '0117 496 0123', 'International against national'],
        ['+1 650 253 0000', '+1 (650) 253-0000', 'The same number, punctuated differently'],
        ['+44 117 496 0123', '496 0123', 'A full number against a local one'],
        ['+44 117 496 0123 ext. 5', '+44 117 496 0123', 'With and without an extension'],
        ['+44 117 496 0123', '+44 117 496 0124', 'One digit apart'],
        ['+44 117 496 0123', 'reception', 'A number against something else'],
    ];
@endphp

@section('content')
<div @class(['page', 'has-result' => $result !== null])>
    <h1>Compare two phone numbers</h1>
@if ($result === null)
    <p class="lead">
        People write the same number in many ways. <code>PhoneNumberUtil::isNumberMatch()</code> says whether two
        of them would ring the same phone, and how sure it is.
    </p>
@endif

    <form class="lookup lookup-pair" method="get" action="/compare">
        <div class="field">
            <label for="first">First number</label>
            <input id="first" name="first" type="text" value="{{ $input->first }}" required
                   autocomplete="off" autocapitalize="off" autocorrect="off" spellcheck="false"
                   placeholder="+44 117 496 0123"@if ($input->first === '') autofocus @endif>
        </div>
        <div class="field">
            <label for="second">Second number</label>
            <input id="second" name="second" type="text" value="{{ $input->second }}" required
                   autocomplete="off" autocapitalize="off" autocorrect="off" spellcheck="false"
                   placeholder="0117 496 0123">
        </div>
        <div class="field field-submit">
            <button type="submit">Compare</button>
        </div>
        <input type="hidden" name="v" value="{{ $libraryVersion }}">
    </form>

@if ($result === null)
    <section class="examples" aria-labelledby="examples-heading">
        <h2 id="examples-heading">Things to try</h2>
        <ul class="directory directory-single">
@foreach ($examples as [$first, $second, $description])
            <li>
                <a href="{{ result_url('compare', ['first' => $first, 'second' => $second]) }}" rel="nofollow">
                    <span class="entry-name">{{ $description }}</span>
                    <span class="entry-leader" aria-hidden="true"></span>
                    <span class="entry-number">{{ $first }} <span class="entry-versus">and</span> {{ $second }}</span>
                </a>
            </li>
@endforeach
        </ul>
    </section>
@else
@php
    // The colour of the marker beside the verdict, and the verdict itself
    [$tone, $label] = match ($result->match) {
        MatchType::EXACT_MATCH => ['valid', 'The same number'],
        MatchType::NSN_MATCH => ['valid', 'The same number, as far as can be told'],
        MatchType::SHORT_NSN_MATCH => ['possible', 'Possibly the same number'],
        MatchType::NO_MATCH => ['impossible', 'Different numbers'],
        MatchType::NOT_A_NUMBER => ['error', 'Not two phone numbers'],
    };
@endphp
    <section class="summary" aria-labelledby="summary-heading">
        <h2 id="summary-heading" class="visually-hidden">Result</h2>
        <p class="summary-pair">
            <span>{{ $input->first }}</span>
            <span class="summary-pair-versus">and</span>
            <span>{{ $input->second }}</span>
        </p>
        <p class="verdict verdict-{{ $tone }}">
            <span class="verdict-label">{{ $label }}</span>
        </p>
        <p class="summary-explanation">{{ CompareResult::meaning($result->match) }}</p>
    </section>

    <section class="report" id="comparing">
        <header class="report-header">
            <h2>Comparing</h2>
            <p class="report-class">PhoneNumberUtil</p>
            <p class="report-note">
                <code>isNumberMatch()</code> takes strings or <code>PhoneNumber</code> objects, in any combination.
            </p>
        </header>
        <div class="report-body">
            <pre class="code"><code>@include('partials.code', ['source' => $result->code])</code></pre>
            <table class="calls meanings">
                <thead>
                    <tr>
                        <th scope="col">Returns</th>
                        <th scope="col">Meaning</th>
                    </tr>
                </thead>
                <tbody>
@foreach (CompareResult::answers() as $answer)
                    <tr @if ($answer === $result->match)class="is-returned" aria-current="true"@endif>
                        <th scope="row">@include('partials.value', ['value' => $answer])</th>
                        <td>{{ CompareResult::meaning($answer) }}</td>
                    </tr>
@endforeach
                </tbody>
            </table>
        </div>
    </section>
@endif
</div>
@endsection
