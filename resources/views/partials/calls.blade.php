{{--
    The calls made in one section of a report, and what each returned.

    $section    An App\Report\Section
--}}
<table class="calls">
    <thead>
        <tr>
            <th scope="col">Call</th>
            <th scope="col">Returns</th>
        </tr>
    </thead>
    <tbody>
@foreach ($section->rows() as $row)
        <tr>
            <th scope="row"><code><span class="call-object">{{ $row->object }}-&gt;</span>@if ($row->docsUrl !== null)<a class="call-method" href="{{ $row->docsUrl }}">{{ $row->method }}</a>@else<span class="call-method">{{ $row->method }}</span>@endif<span class="call-arguments">(@include('partials.code', ['source' => $row->arguments]))</span></code></th>
            <td>@include('partials.value', ['value' => $row->value])@if ($row->note !== '') <span class="note">{{ $row->note }}</span>@endif</td>
        </tr>
@endforeach
    </tbody>
</table>
