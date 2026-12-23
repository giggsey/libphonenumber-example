@extends('layout', ['page' => 'failure'])

@section('content')
<div class="page page-message">
    <h1>Something went wrong</h1>
    <p class="lead">
        The demo ran into an error it was not expecting, and it has been noted.
    </p>
    <p>
        If it keeps happening for one particular input, that input is worth
        <a href="https://github.com/giggsey/libphonenumber-for-php/issues">reporting as an issue</a>:
        it has probably found a bug in the library.
    </p>
    <p><a href="/">Back to the start</a></p>
</div>
@endsection
