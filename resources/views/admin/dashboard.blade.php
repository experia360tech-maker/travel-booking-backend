@extends('admin.layout')
@section('content')
@php
$modes=['flight'=>'Flights','train'=>'Trains','bus'=>'Buses'];
$money=fn($v)=>'₹'.number_format($v/100,$v%100?2:0);
$ist=fn($v)=>\Carbon\Carbon::parse($v,'UTC')->timezone('Asia/Kolkata')->format('d M Y · H:i');
@endphp
<!-- <aside>
<strong class="brand"><svg><use href="#flight"/></svg>Wayline</strong>

<nav>
    @foreach([
        'overview' => 'Overview',
        'bookings' => 'Bookings',
        'users' => 'Users',
    ] as $key => $label)

        <a href="/admin{{ $key === 'overview' ? '' : '/'.$key }}"
           @if($page === $key) aria-current="page" @endif>
            <svg>
                <use href="#{{ $key }}"/>
            </svg>
            {{ $label }}
        </a>

    @endforeach
    @php
        $children = ['trains'=>'train','flights'=>'flight','buses'=>'bus','hotels'=>'hotel'];
        $expanded = $page === 'trips' || isset($children[$page]);
    @endphp
    <div class="trip-parent">
        <a href="/admin/trips" @if($page==='trips') aria-current="page" @endif>
            <svg><use href="#trips"/></svg>All Trips
        </a>
        <button type="button" aria-label="Toggle trip categories" aria-controls="trip-children"
            aria-expanded="{{ $expanded ? 'true' : 'false' }}"
            onclick="const menu=document.getElementById('trip-children'); menu.hidden=!menu.hidden; this.setAttribute('aria-expanded', String(!menu.hidden))">
            <svg aria-hidden="true" viewBox="0 0 24 24"><path d="M6 9l6 6 6-6"/></svg>
        </button>
    </div>
    <div id="trip-children" @if(!$expanded) hidden @endif>
        @foreach($children as $key=>$icon)
            <a href="/admin/{{ $key }}" @if($page===$key) aria-current="page" @endif>
                <svg><use href="#{{ $icon }}"/></svg>{{ ucfirst($key) }}
            </a>
        @endforeach
    </div>
    <div class="explore-parent">
    <a href="{{ route('admin.explore.index') }}"
       @if(request()->routeIs('admin.explore.*')) aria-current="page" @endif>
        <svg><use href="#hotel"/></svg>
        Explore Management
    </a>
</div>
</nav>

<form method="post" action="/admin/logout">@csrf<button><svg><use href="#exit"/></svg>Sign out</button></form>
</aside> -->

@include('admin.partials.sidebar')
<main class="app">
<header><span>Workspace &nbsp; / &nbsp; <b>{{ ucfirst($page) }}</b></span><div><small>@if($page==='hotels') Hotelbeds @else {{ in_array($page,["flights" ,"trains","overview"])?"Provider search · Demo bookings":"Demo inventory" }} @endif</small><button id="theme" type="button" aria-label="Toggle dark mode">Dark mode</button><strong class="avatar">{{ Str::upper(Str::substr(auth()->user()->name,0,1)) }}</strong>{{ auth()->user()->name }}</div></header>
<div class="wrap">
@if(session('notice'))<section class="profile" role="status">{{ session('notice') }}</section>@endif
@if($errors->any())<section class="profile" role="alert">{{ $errors->first() }}</section>@endif
<div class="hero bp">
    <div class="scene">@include('admin.scene')</div>
    <div class="intro">
        <span>{{ now('Asia/Kolkata')->format('l, d F Y') }}</span>
        <h1>{{ match($page){'overview'=>'Travel overview','trips'=>'Upcoming trips',default=>ucfirst($page)} }}</h1>
        @if($page==='overview')
            <a href="/admin/bookings">View bookings <svg><use href="#arrow"/></svg></a>
        @elseif($page==='users')
            <button type="button" onclick="document.getElementById('new-account').showModal()">+ Add user</button>
        @elseif(in_array($page,['bookings','hotels']))
            <a href="/admin/trips">Manage trips <svg><use href="#arrow"/></svg></a>
        @else
            <button onclick="document.getElementById('create').showModal()">+ Add demo trip</button>
        @endif
    </div>
</div>
@if($page==='hotels')
<section class="profile">
    <h2>Hotelbeds</h2>
    <p>{{ $configured ? 'API credentials configured. Connection unverified.' : 'API credentials are missing.' }}</p>
    Hotel search and reservations are not connected yet.
</section>
@else
@if(in_array($page,['trips','flights','trains','buses']))
    @include('admin.trip')
@endif
@if($page==='overview')
<div class="metrics">
@foreach([['bookings','Total bookings',$stats->total,'bookings'],['rupee','Reserved value',$money($stats->amount),'bookings?status=reserved'],['users','Registered users',$users,'users'],['cancel','Cancelled',$stats->cancelled,'bookings?status=cancelled']] as [$icon,$title,$value,$link])
<a href="/admin/{{ $link }}"><i class="{{ $icon }}"><svg><use href="#{{ $icon }}"/></svg></i><span>{{ $title }}<strong>{{ $value }}</strong></span></a>
@endforeach
</div>
@include('admin.insights',$insights)
<section>
    <div class="heading"><h2>Most booked cities</h2><small>Top destinations · All time · Excludes cancellations</small></div>
    <ol class="city-list">
        @forelse($cities as $city)
            <li>
                <b>{{ Str::title($city->destination) }}</b>
                <span aria-hidden="true"><i style="width:{{ 100 * $city->reservations / $cities->first()->reservations }}%"></i></span>
                <strong>{{ number_format($city->reservations) }} {{ Str::plural('booking',$city->reservations) }}</strong>
            </li>
        @empty
            <li class="empty">Destinations will appear after the first reservation.</li>
        @endforelse
    </ol>
</section>
<section>
<div class="heading"><h2>Latest provider searches</h2><small>Saved for 10 minutes</small></div>
<div class="modes sources">
@foreach(['flights'=>'FlightAPI','trains'=>'RailCore'] as $source=>$name)
@php($last=$providers[$source])
<a href="/admin/{{ $source }}"><i class="{{ $source==='flights'?'flight':'train' }}"><svg><use href="#{{ $source==='flights'?'flight':'train' }}"/></svg></i>
<span><b>{{ $name }}</b>
@if($last)
<strong>{{ $last['count'] }} {{ Str::plural($source==='flights'?'flight offer':'train',$last['count']) }}</strong>
{{ $last['filters']['origin'] }} → {{ $last['filters']['destination'] }} · {{ $last['filters']['departure_date'] }}<br>Checked {{ $ist($last['time']) }} IST
@else
Search {{ $source }} by route and date
@endif
</span><svg><use href="#arrow"/></svg></a>
@endforeach
</div>
</section>
<h2 class="inventory">Local demo inventory</h2>
<div class="modes">
@foreach($modes as $mode=>$label)
<a href="/admin/trips?mode={{ $mode }}"><i class="{{ $mode }}"><svg><use href="#{{ $mode }}"/></svg></i><span><b>{{ $label }}</b>{{ $counts[$mode]??0 }} upcoming demo trips</span><svg><use href="#arrow"/></svg></a>
@endforeach
</div>
@else

@if($customer)
<section class="profile"><b>{{ $customer->name }}</b> · {{ $customer->email }} · User #{{ $customer->id }} · Joined {{ $ist($customer->created_at) }} IST</section>
@endif
@if(in_array($page,['flights','trains']))
@include('admin.provider')
<h2 class="inventory">Local demo {{ $page }}</h2>
@endif
@if($page==='users')
    @include('admin.account')
@endif
<form class="search">
@if($page==='bookings' && request()->filled('destination'))
    <input type="hidden" name="destination" value="{{ request('destination') }}">
    <b>To {{ Str::title(request('destination')) }}</b>
@endif
@if($page==='users')
    <select name="role" aria-label="Account type">
        <option value="">All users</option>
        <option value="admin" @selected(request('role')==='admin')>Admins</option>
        <option value="traveller" @selected(request('role')==='traveller')>Web app users</option>
    </select>
@endif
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
@if(in_array($page,['bookings','trips']))
<select name="mode"  aria-label="Travel mode"><option value="">All modes</option>
@foreach($modes as $mode=>$label)<option value="{{ $mode }}" @selected(request('mode')===$mode)>{{ $label }}</option>@endforeach
</select>
@endif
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
    $type === 'users' => ['User','Email','Role','Joined (IST)','Bookings','History','API session'],
    in_array($type, ['trips', 'flights', 'trains', 'buses']) => ['Mode','Journey','Departure (IST)','Arrival (IST)','Seats left','Fare', ...($page==='overview'?[]:['Actions'])],
    default => ['Booked by','Journey','Departure (IST)','Total','Status','']
} as $head)
<th>{{ $head }}</th>
@endforeach
</tr></thead><tbody>
@foreach($records as $r)
<tr>
@if($type==='users')
<td><b>{{ $r->name }}</b><small>#{{ $r->id }}</small></td><td>{{ $r->email }}</td><td>{{ $r->is_admin?'Admin':'Web app user' }}</td><td>{{ $ist($r->created_at) }}</td><td>{{ $r->total }}</td><td><a href="/admin/bookings?user={{ $r->id }}">View history →</a></td>
<td>
@if(!$r->is_admin && $r->api_token_expires_at > now()->toDateTimeString())
<form method="post" action="/admin/users/{{ $r->id }}/session" onsubmit="return confirm('Sign this traveller out of the app?')">
@csrf @method('DELETE')
<button>Revoke session</button>
</form>
@else {{ $r->is_admin ? 'Admin' : 'Inactive' }} @endif
</td>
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
@if($page!=='overview')
<td><button onclick="document.getElementById('trip{{ $r->id }}').showModal()">Manage</button>
@include('admin.trip',['trip'=>$r])
</td>
@endif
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
@if(!$r->cancelled_at && $r->departure_utc > now()->toDateTimeString())
<form class="action" method="post" action="/admin/bookings/{{ $r->reference }}" onsubmit="return confirm('Cancel this booking and return the seats?')">
@csrf @method('DELETE')
<button class="danger">Cancel booking</button>
</form>
@endif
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
@endif
</div></main>
@endsection
