@php
    $peak = max(1,max(array_column($series,'bookings')));
    $reserved = array_sum(array_column($series,'reserved'));
    $total = array_sum(array_column($series,'bookings'));
    $cancelled = array_sum(array_column($series,'cancelled'));
    $coordinates = [
        'delhi'=>[77.2,28.6],'jaipur'=>[75.8,26.9],'mumbai'=>[72.88,19.08],'pune'=>[73.86,18.52],
        'bengaluru'=>[77.6,12.97],'chennai'=>[80.27,13.08],'hyderabad'=>[78.49,17.39],'kolkata'=>[88.36,22.57],
        'agra'=>[78,27.18],'ahmedabad'=>[72.57,23.02],'surat'=>[72.83,21.17],'mysuru'=>[76.64,12.3],
        'lucknow'=>[80.95,26.85],'chandigarh'=>[76.78,30.73],'kochi'=>[76.27,9.93],'indore'=>[75.86,22.72],
        'bhopal'=>[77.41,23.26],'nagpur'=>[79.09,21.15],'patna'=>[85.14,25.59],'varanasi'=>[82.97,25.32]
    ];
@endphp
@php
    $alerts = [];
    foreach ($health as $service=>$info) {
        if ($info['last'] && !$info['last']['ok']) $alerts[] = $service.' · '.$info['last']['status'].' at '.$ist($info['last']['time']).' IST';
        if (in_array(0,$info['last']['limits']??[],true)) $alerts[] = $service.' reported no remaining requests at the last check.';
    }
    if ($events->firstWhere('action','Cancelled')) $alerts[] = 'Recent cancellations appear in the activity feed.';
@endphp
@if($alerts)
<section id="alerts" role="status" data-version="{{ hash('sha256',implode('|',$alerts).($events->firstWhere('action','Cancelled')->id??'')) }}">
    <div class="heading"><h2>Notifications</h2><button type="button">Dismiss</button></div>
    @foreach($alerts as $alert)<p>{{ $alert }}</p>@endforeach
</section>
@endif
<section class="trend"  id="trend">
    <div class="heading">
        <h2>Booking trends</h2>
        <div class="periods">
            @foreach(['daily','weekly','monthly'] as $option)
                <a href="{{ request()->fullUrlWithQuery(['period'=>$option]) }}#trend" @if($period===$option) aria-current="true" @endif>{{ ucfirst($option) }}</a>
            @endforeach
        </div>
        <div class="downloads">
            @foreach(['xlsx'=>'Excel','pdf'=>'PDF'] as $format=>$label)
                <a href="/admin/reports/{{ $format }}?period={{ $period }}" download>↓ {{ $label }}</a>
            @endforeach
        </div>
    </div>
    <div class="scroll">
        <div class="bars" style="min-width:{{ count($series)*60 }}px">
            @foreach($series as $date=>$row)
                <div title="{{ $date }} · {{ $row['bookings'] }} booked · {{ $row['cancelled'] }} cancelled · {{ $money($row['reserved']) }} reserved">
                    <b>{{ $row['bookings'] }}</b>
                    <span style="height:{{ 125*$row['bookings']/$peak }}px"><span style="height:{{ 100*$row['cancelled']/max(1,$row['bookings']) }}%"></span></span>
                    <small>{{ $row['label'] }}</small>
                </div>
            @endforeach
        </div>
    </div>
    <div class="legend"><b>● Reserved</b><b>● Cancelled</b>By booking date (IST) · Latest period in progress</div>
    <details class="period-details">
        <summary>View amounts by period</summary>
        <div class="scroll"><table>
            <thead><tr><th>Period start</th><th>Bookings</th><th>Cancelled</th><th>Reserved value</th><th>Cancelled value</th></tr></thead>
            <tbody>
            @foreach($series as $date=>$row)
                <tr><td>{{ $date }}</td><td>{{ $row['bookings'] }}</td><td>{{ $row['cancelled'] }}</td>
                    <td>{{ $money($row['reserved']) }}</td><td>{{ $money($row['voided']) }}</td></tr>
            @endforeach
            </tbody>
        </table></div>
    </details>
    <div class="figures">
        <div>Reserved value<strong>{{ $money($reserved) }}</strong></div>
        <div>Cancellation rate<strong>{{ $total ? round(100*$cancelled/$total,1).'%' : '—' }}</strong></div>
        <div>Cancelled value<strong>{{ $money(array_sum(array_column($series,'voided'))) }}</strong></div>
        <div>Refunds<strong>Untracked</strong></div>
    </div>
    <div class="estimate">
        <label>Estimated costs (₹) <input id="cost" type="number" min="0" step=".01" placeholder="Enter costs"></label>
        <b>Estimated profit <output id="profit" for="cost" data-value="{{ $reserved }}">—</output></b>
        <small>Reserved value less costs for this period. Payments and refunds are not recorded.</small>
    </div>
</section>
<div class="panels">
<section>
    <div class="heading"><h2>Bookings by mode</h2><small>All time · Reserved</small></div>
    @php
        $flightShare = 100*($split['flight']??0)/max(1,$split->sum());
        $railEnd = $flightShare + 100*($split['train']??0)/max(1,$split->sum());
    @endphp
    <div class="breakdown">
        <div class="ring" @if($split->sum()) style="background:conic-gradient(#7658cd {{ $flightShare }}%,#ffac57 0 {{ $railEnd }}%,#259a8c 0)" @endif>
            <b>{{ $split->sum() }}</b>
        </div>
        <div>
            @foreach($modes as $mode=>$label)
                <a href="/admin/bookings?status=reserved&mode={{ $mode }}"><i class="{{ $mode }}"><svg><use href="#{{ $mode }}"/></svg></i>{{ $label }} <b>{{ $split[$mode]??0 }}</b></a>
            @endforeach
        </div>
    </div>
</section>
<section>
    <div class="heading"><h2>Most searched destinations</h2></div>
    <ol class="city-list">
    @forelse($searches as $search)
        <li><b>{{ Str::length($search->destination)<=4 ? Str::upper($search->destination) : Str::title($search->destination) }}</b>
            <span><i style="width:{{ 100*$search->hits/$searches->first()->hits }}%"></i></span>
            <strong>{{ $search->hits }} {{ Str::plural('search',$search->hits) }}</strong>
        </li>
    @empty
        <li class="empty">Waiting for the first destination search.</li>
    @endforelse
    </ol>
    <p>Successful web app searches since tracking began. City names and station or airport codes are counted separately.</p>
</section>
<section>
    <div class="heading"><h2>India destinations</h2><small>All time · Reserved</small></div>
    <div class="map">
        @foreach($coordinates as $city=>[$lon,$lat])
            @if(isset($destinations[$city]))
                <button class="pin" style="left:{{ ($lon-67)*100/32 }}%;top:{{ (37-$lat)*100/30 }}%" data-city="{{ $city }}" title="{{ ucfirst($city) }} · {{ $destinations[$city] }} bookings" aria-label="{{ ucfirst($city) }}, {{ $destinations[$city] }} bookings">{{ $destinations[$city] }}</button>
            @endif
        @endforeach
    </div>
    <form class="map-select" action="/admin/bookings">
        <input type="hidden" name="status" value="reserved">
        <label for="map-city">Destination</label>
        <select id="map-city" required name="destination">
            <option value="">Select a city or map marker</option>
            @foreach($destinations as $city=>$num)
                <option value="{{ $city }}">{{ Str::title($city) }} · {{ $num }} {{ Str::plural('booking',$num) }}</option>
            @endforeach
        </select>
        @if($destinations->isNotEmpty())<button>View bookings</button>@endif
    </form>
    <p>Markers cover 20 Indian cities. All booked destinations appear in the list. Map data from Natural Earth.</p>
</section>
<section id="calendar">
    <div class="heading"><h2>Upcoming departures</h2></div>
    <div class="month">
        @foreach([-1,0,1] as $step)
            @if($step===0)<b>{{ $month->format('F Y') }}</b>
            @else
                <a aria-label="{{ $step<0?'Previous month':'Next month' }}" href="{{ request()->fullUrlWithQuery(['month'=>$month->addMonths($step)->format('Y-m')]) }}#calendar">{{ $step<0?'←':'→' }}</a>
            @endif
        @endforeach
    </div>
    <div class="calendar">
        @foreach(['Mo','Tu','We','Th','Fr','Sa','Su'] as $day)<b>{{ $day }}</b>@endforeach
        @for($n=1;$n<=$month->daysInMonth;$n++)
            @php($key=$month->day($n)->toDateString())
            <div @if($n===1) style="grid-column:{{ $month->dayOfWeekIso }}" @endif>
            @if(isset($departures[$key]))
                <a href="/admin/trips?date={{ $key }}" aria-label="{{ $key }} · {{ $departures[$key] }} departures">{{ $n }}<small>{{ $departures[$key] }}</small></a>
            @else {{ $n }} @endif
            </div>
        @endfor
    </div>
    <p>Counts use the departure date at origin. Select a date to view trips.</p>
</section>
<section>
    <div class="heading"><h2>Top 10 customers</h2><small>All time · Reserved</small></div>
    <div class="figures">
        <div>New users · 30 days<strong>{{ $signups }}</strong></div>
        <div>Repeat customers · All time<strong>{{ $returning }}</strong></div>
    </div>
    @forelse($leaders as $leader)
        <a class="line" href="/admin/bookings?status=reserved&user={{ $leader->id }}">
            <span>{{ $loop->iteration }}. {{ $leader->name }}</span>
            <small>{{ $leader->total }} {{ Str::plural('booking',$leader->total) }} · {{ $money($leader->amount) }}</small>
        </a>
    @empty
        <div class="empty">No customer reservations yet.</div>
    @endforelse
</section>
<section>
    <div class="heading"><h2>Recent activity</h2><small>Latest six events</small></div>
    @forelse($events as $event)
        <a class="line" href="/admin/bookings?{{ $event->action==='Joined'?'user':'q' }}={{ $event->id }}">
            <span>{{ $event->action==='Joined'?'New account #'.$event->id:$event->action.' · '.Str::limit($event->id,8,'') }}</span>
            <small>{{ $ist($event->happened) }} IST</small>
        </a>
    @empty
        <div class="empty">No activity yet.</div>
    @endforelse
</section>
</div>
<section>
    <div class="heading"><h2>Provider health</h2><small>Last response within 24 hours · No automatic requests</small></div>
    @foreach($health as $name=>$provider)
        @php($lastCall=$provider['last'])
        <div class="line">
            <b>{{ $name }}</b>
            @if($lastCall)
                <em class="{{ $lastCall['ok']?'':'off' }}">{{ $lastCall['status'] }}</em>
                <small>{{ $ist($lastCall['time']) }} IST</small>
                @foreach($lastCall['limits'] as $periodName=>$amount)
                    <small>{{ $amount }} remaining / {{ $periodName }} at last call</small>
                @endforeach
                @if(!$lastCall['limits'])<small>Balance unavailable</small>@endif
            @else
                <small>{{ $provider['configured']?'Awaiting request':'Not configured' }}</small>
            @endif
        </div>
    @endforeach
</section>
