@php
    $flight = $page === 'flights';
    $last = $providers[$page];
    $filters = $last['filters'] ?? [];
    $minimum = now()->addDays($flight ? 1 : 0)->toDateString();
    $field = fn($key,$fallback) => old($key, $filters[$key] ?? $fallback);
@endphp
<section class="provider">
    <div class="heading">
        <h2>{{ $flight ? 'FlightAPI · One-way economy' : 'RailCore · Train search' }}</h2>
        <small>Search only · No ticketing</small>
    </div>
    <form class="search" method="post" action="/admin/{{ $page }}/search">
        @csrf
        @foreach(['origin'=>['From','DEL','NDLS'],'destination'=>['To','BOM','MMCT']] as $key=>[$label,$airport,$station])
            <label>{{ $label }} · {{ $flight?'Airport':'Station' }} code
                <input required name="{{ $key }}" maxlength="{{ $flight?3:5 }}" pattern="{{ $flight?'[A-Za-z]{3}':'[A-Za-z0-9]{2,5}' }}" value="{{ $field($key,$flight?$airport:$station) }}">
            </label>
        @endforeach
        <label>Departure date
            <input required type="date" name="departure_date" min="{{ $minimum }}" value="{{ $field('departure_date',now()->addWeek()->toDateString()) }}">
        </label>
        @if($flight)
            <label>Adults<input type="number" name="adults" min="1" max="6" required value="{{ $field('adults',1) }}"></label>
        @else
            <label>Quota<select name="quota">
                <option value="GN">General</option><option value="TQ" @selected($field('quota','GN')==='TQ')>Tatkal</option>
            </select></label>
            <label>Match<select name="match">
                <option value="station">Station</option><option value="city" @selected($field('match','station')==='city')>City</option>
            </select></label>
        @endif
        <button>Search {{ $page }}</button>
    </form>
    <p>Searches may use provider credits. Your last successful result stays here for 10 minutes.</p>
    @if($last)
        <div class="heading">
            <h2>{{ $last['count'] }} {{ Str::plural($flight?'flight offer':'train',$last['count']) }} · {{ $filters['origin'] }} → {{ $filters['destination'] }}</h2>
            <small>{{ $filters['departure_date'] }} · {{ $flight?($filters['adults']??1).' adult(s)':($filters['quota']??'GN').' / '.($filters['match']??'station') }} · Checked {{ $ist($last['time']) }} IST</small>
        </div>
        @if($last['count'])
            <div class="scroll"><table>
                <thead><tr>
                    @foreach($flight?['Airline','Departure','Arrival','Stops','Fare (INR)']:['Train','Departure','Arrival','Duration','Details'] as $title)
                        <th>{{ $title }}</th>
                    @endforeach
                </tr></thead>
                <tbody>
                @foreach($last['items'] as $item)
                    <tr>
                    @if($flight)
                        <td><b>{{ implode(', ', $item['airlines']) ?: '—' }}</b></td>
                        <td>{{ $item['departure'] }}</td><td>{{ $item['arrival'] }}</td>
                        <td>{{ $item['stops'] ?? '—' }}</td><td><b>₹{{ number_format($item['amount'],2) }}</b></td>
                    @else
                        @php
                            $value = function (...$keys) use ($item) {
                                foreach ($keys as $key) {
                                    $v = data_get($item,$key);
                                    if (is_scalar($v) && $v !== '') return $v;
                                }
                                return '—';
                            };
                        @endphp
                        <td><b>{{ $value('trainName','train_name','name','train.name') }}</b>
                            <small>{{ $value('trainNumber','train_number','trainNo','train_no','number','train.number') }}</small></td>
                        <td><small>{{ $value('from_station_code') }}</small>{{ $value('departureTime','departure_time','departure.time','departure','from.time','depTime') }}</td>
                        <td><small>{{ $value('to_station_code') }}</small>{{ $value('arrivalTime','arrival_time','arrival.time','arrival','to.time','arrTime') }}</td>
                        <td>@if(is_numeric($item['duration_minutes'] ?? null))
                            {{ intdiv((int)$item['duration_minutes'],60) }}h {{ $item['duration_minutes'] % 60 }}m
                        @else
                            {{ $value('duration','travelTime','travel_time') }}
                        @endif</td>
                        <td><details><summary>Route data</summary><pre>{{ json_encode($item,JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre></details></td>
                    @endif
                    </tr>
                @endforeach
                </tbody>
            </table></div>
        @else
            <div class="empty">@if($flight)
                    No results for this search. Try another date or route.
                @else
                    No trains found for this search. Try another date or select City to include nearby stations.
                @endif</div>
        @endif
    @endif
</section>
