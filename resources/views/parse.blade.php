{{--
    The front page: a form for a phone number and, once one has been entered, everything the
    library says about it.

    $input        An App\Demo\ParseInput
    $regions      An App\Demo\Regions
    $result       An App\Demo\ParseResult, or null
--}}
@extends('layout')

@use('App\Demo\ParseInput')
@use('App\Demo\Verdict')
@use('App\Library')
@use('libphonenumber\PhoneNumberUtil')
@use('function App\View\short_name')
@use('function App\View\result_url')

@php
    $callingCodes = $regions->callingCodes();
    $customised = $input->language !== ParseInput::DEFAULT_LANGUAGE || $input->userRegion !== null;

    // Inputs that each show off something different
    $examples = [
        ['+44 117 496 0123', '', 'An international number'],
        ['(650) 253-0000', 'US', 'A national number, which needs a region'],
        ['+1 650 253 0000 ext. 4321', '', 'With an extension'],
        ['1-800-FLOWERS', 'US', 'Letters instead of digits'],
        ['tel:+41-44-668-18-00', '', 'An RFC 3966 URI'],
        ['07400 123456', 'GB', 'A mobile, with its carrier'],
        ['112', 'FR', 'An emergency short number'],
        ['+800 1234 5678', '', 'International freephone, tied to no country'],
        ['+1 555 555 5555', '', 'The right length, but not a number in use'],
        ['253-0000', 'US', 'A local number, missing its area code'],
        ['+44 117 496 01234', '', 'Too long to be possible'],
        ['0161 496 0000', '', 'A national number without a region'],
    ];
@endphp

@section('content')
<div @class(['page', 'has-result' => $result !== null])>
    <h1>Parse a phone number</h1>
@if ($result === null)
    <p class="lead">
        See what <a href="https://github.com/giggsey/libphonenumber-for-php">libphonenumber-for-php</a> makes of a
        phone number: whether it is valid, what kind of line it is, where it is from and how to write it.
    </p>
@endif

    <form class="lookup" method="get" action="/">
        <div class="field field-main">
            <label for="phonenumber">Phone number</label>
            <input id="phonenumber" name="phonenumber" type="text" value="{{ $input->number }}" required
                   autocomplete="off" autocapitalize="off" autocorrect="off" spellcheck="false"
                   placeholder="+44 117 496 0123"@if ($input->number === '') autofocus @endif>
        </div>
        <div class="field field-region">
            <label for="country">Default region</label>
            <select id="country" name="country" data-suggest-region>
                <option value="">None, it starts with a country code</option>
@foreach ($regions->all() as $code => $name)
                <option value="{{ $code }}" @selected($code === $input->defaultRegion)>{{ $name }} ({{ $code }}) +{{ $callingCodes[$code] }}</option>
@endforeach
            </select>
        </div>
        <div class="field field-submit">
            <button type="submit">Parse</button>
        </div>
        <details class="options"@if ($customised) open @endif>
            <summary>Geocoding options</summary>
            <div class="options-fields">
                <div class="field">
                    <label for="language">Language</label>
                    <input id="language" name="language" type="text" value="{{ $input->language === ParseInput::DEFAULT_LANGUAGE ? '' : $input->language }}"
                           autocomplete="off" autocapitalize="off" spellcheck="false" placeholder="en" size="8" maxlength="24"
                           aria-describedby="language-hint">
                    <p class="hint" id="language-hint">
                        Language for place and carrier names, as a tag such as <code>de</code>, <code>ja</code> or <code>zh-Hant</code>.
                    </p>
                </div>
                <div class="field">
                    <label for="region">Your region</label>
                    <input id="region" name="region" type="text" value="{{ $input->userRegion }}"
                           autocomplete="off" autocapitalize="characters" spellcheck="false" placeholder="GB" size="8" maxlength="2"
                           pattern="[A-Za-z]{2}" aria-describedby="region-hint">
                    <p class="hint" id="region-hint">
                        Two letters. A number from your own region is described by its town or area, any other by its country.
                    </p>
                </div>
            </div>
        </details>
        <input type="hidden" name="v" value="{{ $libraryVersion }}">
    </form>

@if ($result === null)
    <section class="examples" aria-labelledby="examples-heading">
        <h2 id="examples-heading">Things to try</h2>
        <ul class="directory">
@foreach ($examples as [$number, $region, $description])
            <li>
                <a href="{{ result_url('parse', ['phonenumber' => $number, 'country' => $region]) }}" rel="nofollow">
                    <span class="entry-name">{{ $description }}</span>
                    <span class="entry-leader" aria-hidden="true"></span>
                    <span class="entry-number">{{ $number }}@if ($region !== '') <span class="region-code">{{ $region }}</span>@endif</span>
                </a>
            </li>
@endforeach
        </ul>
    </section>
@else
@php
    $summary = $result->summary;
@endphp
@if ($summary === null)
    <section class="summary summary-error" aria-labelledby="summary-heading">
        <h2 id="summary-heading" class="visually-hidden">Result</h2>
        <p class="summary-number">{{ $input->number }}</p>
        <p class="verdict verdict-error"><span class="verdict-label">Not a phone number</span></p>
        <p class="summary-explanation">{{ $result->errorExplanation }}</p>
    </section>
@else
    <section class="summary" aria-labelledby="summary-heading">
        <h2 id="summary-heading" class="visually-hidden">Result</h2>
        <p class="summary-number">{{ $summary->headline }}</p>
        <p class="verdict verdict-{{ $summary->verdict->value }}">
            <span class="verdict-label">{{ $summary->verdict->label() }}</span>
@if ($summary->type !== '' && $summary->verdict === Verdict::Valid)
            <span class="verdict-type">{{ $summary->type }}</span>
@endif
        </p>
@if ($summary->explanation !== '')
        <p class="summary-explanation">{{ $summary->explanation }}</p>
@endif
        <dl class="facts">
            <div>
                <dt>Country</dt>
@if ($summary->regionCode === PhoneNumberUtil::REGION_CODE_FOR_NON_GEO_ENTITY)
                <dd>None <span class="fact-extra">+{{ $summary->countryCode }} is not tied to a country</span></dd>
@else
@if ($summary->regionCode !== null && $regions->isSupported($summary->regionCode))
                <dd><a href="{{ route('region.show', ['country' => $summary->regionCode], false) }}">{{ $summary->regionName }}</a> <span class="fact-extra">+{{ $summary->countryCode }}</span></dd>
@else
                <dd>{{ $summary->regionName }} <span class="fact-extra">+{{ $summary->countryCode }}</span></dd>
@endif
@endif
            </div>
@if ($summary->location !== '')
            <div>
                <dt>Location</dt>
                <dd>{{ $summary->location }}</dd>
            </div>
@endif
@if ($summary->carrier !== '')
            <div>
                <dt>Carrier</dt>
                <dd>{{ $summary->carrier }} <span class="fact-extra">when first issued</span></dd>
            </div>
@endif
@if ($summary->timeZones !== [])
            <div>
                <dt>{{ count($summary->timeZones) === 1 ? 'Time zone' : 'Time zones' }}</dt>
@if (count($summary->timeZones) > 4)
                <dd><a href="#time-zones">Any of {{ count($summary->timeZones) }}</a> <span class="fact-extra">the number does not say which</span></dd>
@else
                <dd>
@foreach ($summary->timeZones as $timeZone)
                    <span class="time-zone">{{ $timeZone }} <span class="fact-extra" data-local-time="{{ $timeZone }}"></span></span>
@endforeach
                </dd>
@endif
            </div>
@endif
@if ($summary->verdict !== Verdict::ValidShortNumber)
            <div>
                <dt>E.164</dt>
                <dd><span class="e164">{{ $summary->e164 }}</span> <button type="button" class="copy" data-copy="{{ $summary->e164 }}" hidden>Copy</button></dd>
            </div>
@endif
        </dl>
    </section>
@endif

    <section class="report" id="parsing">
        <header class="report-header">
            <h2>Parsing</h2>
            <p class="report-class"><a href="{{ Library::methodDocsUrl('PhoneNumberUtil', 'parse') }}">PhoneNumberUtil</a></p>
            <p class="report-note">
                <code>parseAndKeepRawInput()</code> is <code>parse()</code> that also remembers what was typed,
                which a few of the calls below go by. Most code only needs <code>parse()</code>.
            </p>
        </header>
        <div class="report-body">
            <pre class="code"><code>@include('partials.code', ['source' => $result->code])</code></pre>
@if ($result->error !== null)
            <table class="calls">
                <thead>
                    <tr>
                        <th scope="col">Thrown</th>
                        <th scope="col">Value</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <th scope="row"><code><span class="call-object">throws</span></code></th>
                        <td><span class="val val-enum">{{ short_name($result->error::class) }}</span></td>
                    </tr>
                    <tr>
                        <th scope="row"><code><span class="call-object">$exception-&gt;</span><span class="call-method">getErrorType</span><span class="call-arguments">()</span></code></th>
                        <td><span class="val val-enum"><span class="val-type">NumberParseException::</span>{{ $result->errorType() }}</span></td>
                    </tr>
                    <tr>
                        <th scope="row"><code><span class="call-object">$exception-&gt;</span><span class="call-method">getMessage</span><span class="call-arguments">()</span></code></th>
                        <td><span class="val val-str">{{ $result->error->getMessage() }}</span></td>
                    </tr>
                </tbody>
            </table>
@endif
        </div>
    </section>

@foreach ($result->sections as $section)
    <section class="report" id="{{ $section->id }}">
        <header class="report-header">
            <h2>{{ $section->title }}</h2>
            <p class="report-class">@if ($section->docsUrl() !== null)<a href="{{ $section->docsUrl() }}">{{ $section->className }}</a>@else{{ $section->className }}@endif</p>
        </header>
        <div class="report-body">
@if ($section->setup !== '')
            <pre class="code"><code>@include('partials.code', ['source' => $section->setup])</code></pre>
@endif
@include('partials.calls', ['section' => $section])
        </div>
    </section>
@endforeach

@if ($result->dialling !== [])
    <section class="report" id="dialling">
        <header class="report-header">
            <h2>Calling from abroad</h2>
            <p class="report-class"><a href="{{ Library::methodDocsUrl('PhoneNumberUtil', 'formatOutOfCountryCallingNumber') }}">PhoneNumberUtil</a></p>
            <p class="report-note">What to dial to reach this number from a landline, and from a mobile, in another region.</p>
        </header>
        <div class="report-body">
@include('partials.dialling', ['rows' => $result->featuredDialling()])
            <details class="more">
                <summary>All {{ count($result->dialling) }} regions</summary>
@include('partials.dialling', ['rows' => $result->dialling])
            </details>
        </div>
    </section>
@endif

    <p class="cross-check">
        Not what you expected?
        <a href="{{ $result->upstreamUrl }}" rel="nofollow noopener">Try this number in Google’s libphonenumber demo</a>
        to see whether the two agree.
    </p>
@endif
</div>
@endsection
