@extends('layout', ['page' => 'too-many'])

@section('content')
<div class="page page-message">
    <h1>Too many requests</h1>
    <p class="lead">
        That was a lot of lookups in a short time. Wait a minute and they will work again.
    </p>
    <p><a href="/">Back to the start</a></p>
</div>
@endsection
