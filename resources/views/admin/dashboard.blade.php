@extends('admin.layout')
@section('content')
@php
$modes=['flight'=>'Flights','train'=>'Trains','bus'=>'Buses'];
$money=fn($v)=>'₹'.number_format($v/100,$v%100?2:0);
$ist=fn($v)=>\Carbon\Carbon::parse($v,'UTC')->timezone('Asia/Kolkata')->format('d M Y · H:i');
@endphp
<aside>
<strong class="brand"><svg><use href="#flight"/></svg>Wayline</strong>

<nav>
    @foreach([
        'overview' => 'Overview',
        'bookings' => 'Bookings',
        'users' => 'Users',
        'trips' => 'All Trips',
        'flights' => 'Flights',
        'trains' => 'Trains',
        'buses' => 'Buses',
    ] as $key => $label)

        <a href="/admin{{ $key === 'overview' ? '' : '/'.$key }}"
           @if($page === $key) aria-current="page" @endif>
            <svg>
                <use href="#{{ $key }}"/>
            </svg>
            {{ $label }}
        </a>

    @endforeach
</nav>

<form method="post" action="/admin/logout">@csrf<button><svg><use href="#exit"/></svg>Sign out</button></form>
</aside>
<main class="app">
<header><span>Workspace &nbsp; / &nbsp; <b>{{ ucfirst($page) }}</b></span><div><small>Demo inventory</small><strong class="avatar">{{ Str::upper(Str::substr(auth()->user()->name,0,1)) }}</strong>{{ auth()->user()->name }}</div></header>
<div class="wrap">
@if($page==='overview')
<div class="hero">
<span>{{ now('Asia/Kolkata')->format('l, d F Y') }}</span>
<h1>Travel overview</h1>
<a href="/admin/bookings">View bookings <svg><use href="#arrow"/></svg></a>
</div>
<div class="metrics">
@foreach([['bookings','Total bookings',$stats->total,'bookings'],['rupee','Reserved value',$money($stats->amount),'bookings?status=reserved'],['users','Registered users',$users,'users'],['cancel','Cancelled',$stats->cancelled,'bookings?status=cancelled']] as [$icon,$title,$value,$link])
<a href="/admin/{{ $link }}"><i class="{{ $icon }}"><svg><use href="#{{ $icon }}"/></svg></i><span>{{ $title }}<strong>{{ $value }}</strong></span></a>
@endforeach
</div>
<div class="modes">
@foreach($modes as $mode=>$label)
<a href="/admin/trips?mode={{ $mode }}"><i class="{{ $mode }}"><svg><use href="#{{ $mode }}"/></svg></i><span><b>{{ $label }}</b>{{ $counts[$mode]??0 }} upcoming trips</span><svg><use href="#arrow"/></svg></a>
@endforeach
</div>
@else
<h1>{{ $page==='trips'?'Upcoming trips':ucfirst($page) }}</h1>
@if($customer)
<section class="profile"><b>{{ $customer->name }}</b> · {{ $customer->email }} · User #{{ $customer->id }} · Joined {{ $ist($customer->created_at) }} IST</section>
@endif
<form class="search">
@if($customer)<input type="hidden" name="user" value="{{ $customer->id }}">@endif
<input name="q" value="{{ request('q') }}" aria-label="Search" placeholder="{{ [
    'users' => 'Name or email',
    'trips' => 'Origin or destination',
    'bookings' => 'User, city or booking ID',
    'flights' => 'Origin or destination',
    'trains' => 'Origin or destination',
    'buses' => 'Origin or destination'
][$page] ?? 'Search...' }}" maxlength="100">


@if($page!=='users')
<select name="mode" aria-label="Travel mode"><option value="">All modes</option>
@foreach($modes as $mode=>$label)<option value="{{ $mode }}" @selected(request('mode')===$mode)>{{ $label }}</option>@endforeach
</select>
<input type="date" name="date" value="{{ request('date') }}" aria-label="Departure date at origin" title="Departure date at origin">
@endif
@if($page==='bookings')
<select name="status" aria-label="Booking status"><option value="">All statuses</option>
@foreach(['reserved','cancelled'] as $status)<option @selected(request('status')===$status) value="{{ $status }}">{{ ucfirst($status) }}</option>@endforeach
</select>
@endif
<button>Search</button><a href="/admin/{{ $page }}">Clear</a>
</form>
@endif
@foreach($page==='overview'?['bookings'=>$rows,'trips'=>$upcoming]:[$page=>$rows] as $type=>$records)
<section>
<div class="heading"><h2>{{ $page==='overview'?($type==='bookings'?'Recent bookings':'Next departures'):number_format($rows->total()).' '.Str::plural('result',$rows->total()) }}</h2>
@if($page==='overview')<a href="/admin/{{ $type }}">View all <svg><use href="#arrow"/></svg></a>@endif</div>
@if(!count($records))
<div class="empty"><i><svg><use href="#{{ ['flights'=>'flight','trains'=>'train','buses'=>'bus'][$type] ?? $type }}"/></svg></i>
@if($type==='bookings'&&!$stats->total)No bookings yet. Reservations will appear here.
@else No matching {{ $type }} found. @endif
</div>
@else
<div class="scroll"><table><thead><tr>
@foreach(match(true) {
    $type === 'users' => ['User','Email','Role','Joined (IST)','Bookings',''],
    in_array($type, ['trips', 'flights', 'trains', 'buses']) => ['Mode','Journey','Departure (IST)','Arrival (IST)','Seats left','Fare'],
    default => ['Booked by','Journey','Departure (IST)','Total','Status','']
} as $head)
<th>{{ $head }}</th>
@endforeach
</tr></thead><tbody>
@foreach($records as $r)
<tr>
@if($type==='users')
<td><b>{{ $r->name }}</b><small>#{{ $r->id }}</small></td><td>{{ $r->email }}</td><td>{{ $r->is_admin?'Admin':'Traveller' }}</td><td>{{ $ist($r->created_at) }}</td><td>{{ $r->total }}</td><td><a href="/admin/bookings?user={{ $r->id }}">View history →</a></td>
@else
@if(in_array($type, ['trips', 'flights', 'trains', 'buses']))
<td><span class="route"><i class="{{ $r->mode }}"><svg><use href="#{{ $r->mode }}"/></svg></i>{{ ucfirst($r->mode) }}</span></td>
@else
<td>@if($r->user_id)<a href="/admin/bookings?user={{ $r->user_id }}">{{ $r->name }}</a>@else Guest @endif<small>{{ $r->email }}</small></td>
@endif
<td><b>{{ ucfirst($r->origin) }} → {{ ucfirst($r->destination) }}</b>@if($type==='bookings')<small>{{ ucfirst($r->mode) }}</small>@endif</td>
<td>{{ $ist($r->departure_utc) }}</td>
@if(in_array($type, ['trips', 'flights', 'trains', 'buses']))
<td>{{ $ist($r->arrival_utc) }}</td><td>{{ $r->available }}</td><td><b>{{ $money($r->fare_paise) }}</b></td>
@else
<td>{{ $money($r->total_paise) }}</td><td><em class="{{ $r->cancelled_at?'off':'' }}">{{ $r->cancelled_at?'Cancelled':'Reserved' }}</em></td>
<td>
@if($page==='overview')<a href="/admin/bookings?q={{ $r->reference }}">Details →</a>
@else
<button onclick="document.getElementById('b{{ $r->reference }}').showModal()">Details</button>
<dialog id="b{{ $r->reference }}"><form method="dialog"><button aria-label="Close">×</button></form>
<h2>{{ ucfirst($r->origin) }} → {{ ucfirst($r->destination) }}</h2>
<p>{{ ucfirst($r->mode) }} · Trip #{{ $r->id }} · {{ $money($r->total_paise) }}</p>
<b>Booking ID</b><p>{{ $r->reference }}</p>
<b>Booked by</b><p>{{ $r->name??'Guest' }} {{ $r->email }}</p>
<b>Passengers</b><p>{{ implode(', ',$r->names) }}</p>
<b>Timeline (IST)</b><p>Booked {{ $ist($r->created_at) }}<br>Departure {{ $ist($r->departure_utc) }}<br>Arrival {{ $ist($r->arrival_utc) }}<br>{{ $r->cancelled_at?'Cancelled '.$ist($r->cancelled_at):'Reserved' }}</p>
</dialog>
@endif
</td>
@endif
@endif
</tr>
@endforeach
</tbody></table></div>
@endif
@if($page!=='overview' && $rows->hasPages())
<footer>@if($rows->previousPageUrl())<a href="{{ $rows->previousPageUrl() }}">← Previous</a>@endif Page {{ $rows->currentPage() }} of {{ $rows->lastPage() }} @if($rows->nextPageUrl())<a href="{{ $rows->nextPageUrl() }}">Next →</a>@endif</footer>
@endif
</section>
@endforeach
</div></main>
@endsection
