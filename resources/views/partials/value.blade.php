{{--
    A value the library returned, shown the way PHP would write it.

    The quotes around a string are drawn by the stylesheet, so that selecting and copying a value
    gives the bare value. The <wbr> lets a long enum wrap after its "::" rather than in the
    middle of a word.

    Every line below ends in a Blade tag, because the line break after one is not printed: a
    value has to sit in its table cell with no space around it.

    $value    Anything App\View\value_kind() knows
--}}
@use('function App\View\short_name')
@use('function App\View\result_url')
@use('function App\View\value_kind')
@switch(value_kind($value))
@case('null')
<span class="val val-null">null</span>@break
@case('bool')
<span class="val val-{{ $value ? 'true' : 'false' }}">{{ $value ? 'true' : 'false' }}</span>@break
@case('int')
<span class="val val-int">{{ $value }}</span>@break
@case('str')
<span class="val val-str">{{ $value }}</span>@break
@case('enum')
<span class="val val-enum"><span class="val-type">{{ short_name($value::class) }}::</span><wbr>{{ $value->name }}</span>@break
@case('number')
<a class="val val-number" href="{{ result_url('parse', $value->query()) }}">{{ $value->text }}</a>@break
@case('list')
<span class="val val-list"><span class="val-punct">[</span>@foreach ($value as $item)
@if (!$loop->first)
<span class="val-punct">, </span>@endif
@include('partials.value', ['value' => $item])@endforeach
<span class="val-punct">]</span></span>@break
@endswitch
