{{--
    What to dial to reach a number from each of some regions.

    $rows    A list of App\Demo\DiallingRow
--}}
            <table class="dialling">
                <thead>
                    <tr>
                        <th scope="col">From</th>
                        <th scope="col"><code>formatOutOfCountryCallingNumber()</code></th>
                        <th scope="col"><code>formatNumberForMobileDialing()</code></th>
                    </tr>
                </thead>
                <tbody>
@foreach ($rows as $row)
                    <tr>
                        <th scope="row"><span class="region-code">{{ $row->regionCode }}</span> {{ $row->regionName }}</th>
                        <td data-label="Landline">{{ $row->outOfCountry }}</td>
                        <td data-label="Mobile">{{ $row->mobileDialling }}</td>
                    </tr>
@endforeach
                </tbody>
            </table>
