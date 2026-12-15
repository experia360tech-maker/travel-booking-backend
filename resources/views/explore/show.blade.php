
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $destination->name }} | Wayline</title>
    <link rel="stylesheet" href="{{ asset('explore.css') }}">
</head>
<body>

<header class="navbar">
    <a href="/" class="logo">Wayline</a>
    <nav>
        <a href="/">Home</a>
        <a href="{{ route('explore.index') }}">Explore</a>
    </nav>
</header>

<main class="container">

    <a href="{{ route('explore.index') }}" class="back-link">
        ← Back to destinations
    </a>

    <section class="detail-hero">

        @if($destination->cover_image)
            <img
                src="{{ asset('storage/' . $destination->cover_image) }}"
                alt="{{ $destination->name }}"
            >
        @endif

        <div class="detail-overlay">
            <span>{{ $destination->country }}</span>
            <h1>{{ $destination->name }}</h1>
            @if($destination->short_description)
                <p>{{ $destination->short_description }}</p>
            @endif
        </div>

    </section>

    <section class="detail-content">

        <div class="main-content">
            <h2>About {{ $destination->name }}</h2>

            <p>
                {!! nl2br(e($destination->description)) !!}
            </p>
        </div>

        <aside class="travel-info">

            <h3>Travel Information</h3>

            @if($destination->city)
                <div>
                    <span>City</span>
                    <strong>{{ $destination->city }}</strong>
                </div>
            @endif

            @if($destination->state)
                <div>
                    <span>State</span>
                    <strong>{{ $destination->state }}</strong>
                </div>
            @endif

            <div>
                <span>Country</span>
                <strong>{{ $destination->country }}</strong>
            </div>

            @if($destination->best_time_to_visit)
                <div>
                    <span>Best Time to Visit</span>
                    <strong>{{ $destination->best_time_to_visit }}</strong>
                </div>
            @endif

        </aside>

    </section>

</main>

<footer>
    © {{ date('Y') }} Wayline. All rights reserved.
</footer>

</body>
</html>
