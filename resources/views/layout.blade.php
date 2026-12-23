{{--
    The frame around every page. A page says @extends('layout') and puts itself in a section
    called "content". App\Providers\AppServiceProvider fills in what is not given here.

    $page         The name of the page's route, or of an error: parse, find, compare, not-found...
    $subject      Shown first in the page title, e.g. the number that was parsed
    $indexable    Whether search engines should index the page
    $canonical    The one address the page should be known by, or null
    $stylesheet, $script, $themeScript, $icon, $libraryVersion, $releaseUrl, $phpVersion
--}}
@php
    $navigation = [
        'parse' => ['/', 'Parse'],
        'find' => ['/find', 'Find in text'],
        'compare' => ['/compare', 'Compare'],
        'type' => ['/as-you-type', 'As you type'],
        'region' => ['/region', 'Regions'],
    ];

    $titles = [
        'find' => 'Find phone numbers in text',
        'compare' => 'Compare two phone numbers',
        'type' => 'Format a number as it is typed',
        'region' => 'Regions',
        'not-found' => 'Page not found',
        'failure' => 'Something went wrong',
        'too-many' => 'Too many requests',
    ];

    $title = implode(' · ', array_filter([$subject, $titles[$page] ?? '', 'libphonenumber-for-php demo']));
@endphp
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>{{ $title }}</title>
<meta name="description" content="Try libphonenumber-for-php in the browser: parse, validate and format phone numbers, find them in text, and look up their region, carrier and time zone.">
<meta name="generator" content="libphonenumber-for-php {{ $libraryVersion }}">
@if (!$indexable)
<meta name="robots" content="noindex, nofollow">
@endif
@if ($canonical !== null)
<link rel="canonical" href="{{ $canonical }}">
@endif
<meta name="color-scheme" content="light dark">
<link rel="icon" href="{{ $icon }}" type="image/svg+xml">
<script src="{{ $themeScript }}"></script>
<link rel="stylesheet" href="{{ $stylesheet }}">
<script src="{{ $script }}" defer></script>
</head>
<body>
<a class="skip-link" href="#main">Skip to content</a>

<header class="masthead">
    <div class="masthead-inner">
        <a class="wordmark" href="/">libphonenumber<span class="wordmark-suffix">-for-php</span></a>
        <nav class="tools" aria-label="Tools">
            <ul>
@foreach ($navigation as $name => [$address, $label])
                <li><a href="{{ $address }}"@if ($name === $page) aria-current="page"@endif>{{ $label }}</a></li>
@endforeach
            </ul>
        </nav>
        <a class="release" href="{{ $releaseUrl }}" title="The release of libphonenumber-for-php this demo is running">{{ $libraryVersion }}</a>
        <div class="theme" role="group" aria-label="Colour scheme" data-theme-switch hidden>
            <button type="button" data-theme-choice="system" aria-pressed="true">System</button>
            <button type="button" data-theme-choice="light" aria-pressed="false">Light</button>
            <button type="button" data-theme-choice="dark" aria-pressed="false">Dark</button>
        </div>
    </div>
</header>

<main id="main">
@yield('content')
</main>

<footer class="colophon">
    <div class="colophon-inner">
        <p>
            Running <a href="{{ $releaseUrl }}">libphonenumber-for-php {{ $libraryVersion }}</a>
            on PHP {{ $phpVersion }}.
        </p>
        <p>
            The library is a PHP port of Google’s <a href="https://github.com/google/libphonenumber">libphonenumber</a>
            and uses its metadata, so the two should always agree. If a result looks wrong, try the same number in
            <a href="https://libphonenumber.appspot.com/">Google’s demo</a>. When both give the same answer the
            metadata is at fault and the report belongs with Google’s project; when they differ, please
            <a href="https://github.com/giggsey/libphonenumber-for-php/issues">open an issue</a>.
        </p>
        <ul class="colophon-links">
            <li><a href="https://github.com/giggsey/libphonenumber-for-php">Library on GitHub</a></li>
            <li><a href="https://giggsey.github.io/libphonenumber-for-php/">Documentation</a></li>
            <li><a href="https://packagist.org/packages/giggsey/libphonenumber-for-php">Packagist</a></li>
            <li><a href="https://github.com/giggsey/libphonenumber-example">Source of this demo</a></li>
        </ul>
    </div>
</footer>
</body>
</html>
