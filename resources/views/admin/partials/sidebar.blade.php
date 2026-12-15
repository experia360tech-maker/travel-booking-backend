
@php
    $page = $page ?? (
        request()->routeIs('admin.explore.*')
            ? 'explore'
            : (request()->segment(2) ?: 'overview')
    );
@endphp

<aside>
    <strong class="brand">
        <svg><use href="#flight"/></svg>
        Wayline
    </strong>

    <nav>
        @foreach([
            'overview' => 'Overview',
            'bookings' => 'Bookings',
            'users' => 'Users',
        ] as $key => $label)

            <a href="/admin{{ $key === 'overview' ? '' : '/'.$key }}"
               @if($page === $key) aria-current="page" @endif>
                <svg><use href="#{{ $key }}"/></svg>
                {{ $label }}
            </a>

        @endforeach

        @php
            $children = [
                'trains' => 'train',
                'flights' => 'flight',
                'buses' => 'bus',
                'hotels' => 'hotel'
            ];

            $expanded = $page === 'trips' || isset($children[$page]);
        @endphp

        <div class="trip-parent">
            <a href="/admin/trips"
               @if($page === 'trips') aria-current="page" @endif>
                <svg><use href="#trips"/></svg>
                All Trips
            </a>

            <button type="button"
                    aria-label="Toggle trip categories"
                    aria-controls="trip-children"
                    aria-expanded="{{ $expanded ? 'true' : 'false' }}"
                    onclick="const menu=document.getElementById('trip-children'); menu.hidden=!menu.hidden; this.setAttribute('aria-expanded', String(!menu.hidden))">
                <svg aria-hidden="true" viewBox="0 0 24 24">
                    <path d="M6 9l6 6 6-6"/>
                </svg>
            </button>
        </div>

        <div id="trip-children" @if(!$expanded) hidden @endif>
            @foreach($children as $key => $icon)
                <a href="/admin/{{ $key }}"
                   @if($page === $key) aria-current="page" @endif>
                    <svg><use href="#{{ $icon }}"/></svg>
                    {{ ucfirst($key) }}
                </a>
            @endforeach
        </div>

        <a href="{{ route('admin.explore.index') }}"
           @if($page === 'explore') aria-current="page" @endif>
            <svg><use href="#hotel"/></svg>
            Explore Management
        </a>
    </nav>

    <form method="post" action="/admin/logout">
        @csrf
        <button>
            <svg><use href="#exit"/></svg>
            Sign out
        </button>
    </form>
</aside>
