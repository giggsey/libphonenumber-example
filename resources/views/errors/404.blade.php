@extends('layout', ['page' => 'not-found'])

@section('content')
<div class="page page-message">
    <h1>Page not found</h1>
    <p class="lead">There is nothing at this address. The demo has five pages:</p>
    <ul class="plain-list">
        <li><a href="/">Parse a phone number</a></li>
        <li><a href="/find">Find phone numbers in text</a></li>
        <li><a href="/compare">Compare two phone numbers</a></li>
        <li><a href="/as-you-type">Format a number as it is typed</a></li>
        <li><a href="/region">Look up a region</a></li>
    </ul>
</div>
@endsection
