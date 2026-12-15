
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Explore Destinations | Wayline</title>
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

    <section class="hero">
        <div>
            <span>DISCOVER YOUR NEXT JOURNEY</span>
            <h1>Explore Amazing Places</h1>
            <p>Find inspiration for your next travel experience.</p>
        </div>
    </section>

    <div class="section-heading">
        <div>
            <span>TRAVEL INSPIRATION</span>
            <h2>Popular Destinations</h2>
        </div>
    </div>

    <div class="destination-grid">

        @forelse($destinations as $destination)

            <a href="{{ route('explore.show', $destination->slug) }}"
               class="destination-card">

                <div class="destination-image">
                    @if($destination->cover_image)
                        <img
                            src="{{ asset('storage/' . $destination->cover_image) }}"
                            alt="{{ $destination->name }}"
                        >
                    @else
                        <div class="image-placeholder">No Image</div>
                    @endif

                    @if($destination->is_featured)
                        <span class="featured">Featured</span>
                    @endif
                </div>

                <div class="destination-info">
                    <span>{{ $destination->country }}</span>
                    <h3>{{ $destination->name }}</h3>

                    <p>
                        {{ $destination->short_description }}
                    </p>

                    <strong>Explore destination →</strong>
                </div>

            </a>

        @empty

            <p>No destinations available currently.</p>

        @endforelse

    </div>

    <div class="pagination">
        {{ $destinations->links() }}
    </div>

</main>

<footer>
    © {{ date('Y') }} Wayline. All rights reserved.
</footer>

</body>
</html>
