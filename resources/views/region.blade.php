{{--
    What the library knows about a region: every region it knows, and then one of them.

    $region     The two letters of the region that is shown, or null
    $regions    An App\Demo\Regions
    $result     An App\Demo\RegionResult, or null
--}}
@extends('layout')

@use('function App\View\result_url')

@php
    $callingCodes = $regions->callingCodes();
@endphp

@section('content')
<div @class(['page', 'has-result' => $result !== null])>
    <h1>Look up a region</h1>
@if ($result === null)
    <p class="lead">
        What the library knows about phone numbers in a country or territory: its calling code, the kinds of
        number it has with an example of each, and its short numbers.
    </p>
@endif

    <form class="lookup lookup-region" method="get" action="/region">
        <div class="field field-main">
            <label for="country">Region</label>
            <select id="country" name="country" required>
                <option value="">Choose one of {{ count($callingCodes) }}</option>
@foreach ($regions->all() as $code => $name)
                <option value="{{ $code }}" @selected($code === $region)>{{ $name }} ({{ $code }}) +{{ $callingCodes[$code] }}</option>
@endforeach
            </select>
        </div>
        <div class="field field-submit">
            <button type="submit">Look up</button>
        </div>
        <input type="hidden" name="v" value="{{ $libraryVersion }}">
    </form>

@if ($result === null)
    <section class="examples" aria-labelledby="examples-heading">
        <h2 id="examples-heading">Every region</h2>
        <ul class="directory">
@foreach ($regions->all() as $code => $name)
            <li>
                <a href="{{ result_url('region', ['country' => $code]) }}" rel="nofollow">
                    <span class="entry-name">{{ $name }}</span>
                    <span class="entry-leader" aria-hidden="true"></span>
                    <span class="entry-number">+{{ $callingCodes[$code] }} <span class="region-code">{{ $code }}</span></span>
                </a>
            </li>
@endforeach
        </ul>
    </section>
@else
    <section class="summary" aria-labelledby="summary-heading">
        <h2 id="summary-heading" class="visually-hidden">Result</h2>
        <p class="summary-number summary-name">{{ $result->name }}</p>
        <dl class="facts">
            <div>
                <dt>Calling code</dt>
                <dd>+{{ $result->callingCode }} <span class="fact-extra">region {{ $result->regionCode }}</span></dd>
            </div>
@if ($result->sharedWith !== [])
            <div>
                <dt>Shares it with</dt>
                <dd>
@foreach ($result->sharedWith as $code => $name)
                    <a href="{{ result_url('region', ['country' => $code]) }}">{{ $name }}</a>@if (!$loop->last), @endif

@endforeach
                </dd>
            </div>
@endif
            <div>
                <dt>National prefix</dt>
@if ($result->nationalPrefix === null)
                <dd>None</dd>
@else
                <dd>{{ $result->nationalPrefix }} <span class="fact-extra">before a number dialled within the region</span></dd>
@endif
            </div>
@if ($result->example !== null)
            <div>
                <dt>An example</dt>
                <dd><a href="{{ result_url('parse', $result->example->query()) }}">{{ $result->example->text }}</a></dd>
            </div>
@endif
        </dl>
    </section>

@foreach ($result->sections as $section)
    <section class="report" id="{{ $section->id }}">
        <header class="report-header">
            <h2>{{ $section->title }}</h2>
            <p class="report-class">@if ($section->docsUrl() !== null)<a href="{{ $section->docsUrl() }}">{{ $section->className }}</a>@else{{ $section->className }}@endif</p>
@if ($section->id === 'examples')
            <p class="report-note">Each leads to everything the library says about that number.</p>
@endif
        </header>
        <div class="report-body">
@if ($section->setup !== '')
            <pre class="code"><code>@include('partials.code', ['source' => $section->setup])</code></pre>
@endif
@include('partials.calls', ['section' => $section])
        </div>
    </section>
@endforeach
@endif
</div>
@endsection
