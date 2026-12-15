
@extends('admin.layout')

@section('content')

@include('admin.partials.sidebar')

<main class="app">

    <header>
        <span>Workspace / <b>Explore Management</b></span>

        <div>
            <small>Destination content management</small>
            <button id="theme" type="button" aria-label="Toggle dark mode">
                Dark mode
            </button>
            <strong class="avatar">
                {{ Str::upper(Str::substr(auth()->user()->name, 0, 1)) }}
            </strong>
            {{ auth()->user()->name }}
        </div>
    </header>

    <div class="wrap">

        <div class="hero bp">
            <div class="intro">
                <span>Travel content management</span>
                <h1>Explore Destinations</h1>
                <p>Manage destinations displayed on your Wayline Explore page.</p>

                <a href="{{ route('admin.explore.create') }}">
                    + Add Destination
                </a>
            </div>
        </div>

        @if(session('success'))
            <section class="profile" role="status">
                {{ session('success') }}
            </section>
        @endif

        <section>
            <div class="heading">
                <h2>All Destinations</h2>
                <small>{{ $destinations->total() }} destinations</small>
            </div>

            <div class="scroll">
                <table>
                    <thead>
                        <tr>
                              <th>Image</th>
                            <th>Name</th>
                            <th>Location</th>
                            <th>Status</th>
                            <th>Featured</th>
                            <th>Actions</th>
                        </tr>
                    </thead>

                    <tbody>
                        @forelse($destinations as $destination)
                            <tr>
                                <td>
    @if($destination->cover_image)
        <img
            src="{{ asset('storage/' . $destination->cover_image) }}"
            alt="{{ $destination->name }}"
            style="width:75px;height:55px;object-fit:cover;border-radius:8px;"
        >
    @else
        <span>No image</span>
    @endif
</td>
                                <td>
                                    <b>{{ $destination->name }}</b>
                                    <small>{{ $destination->slug }}</small>
                                </td>

                                <td>
                                    {{ collect([
                                        $destination->city,
                                        $destination->state,
                                        $destination->country
                                    ])->filter()->implode(', ') }}
                                </td>

                                <td>{{ ucfirst($destination->status) }}</td>

                                <td>
                                    {{ $destination->is_featured ? 'Yes' : 'No' }}
                                </td>

                                <td>
                                    <a href="{{ route('admin.explore.edit', $destination) }}">
                                        Edit
                                    </a>

                                    <form method="POST"
                                          action="{{ route('admin.explore.destroy', $destination) }}"
                                          onsubmit="return confirm('Delete this destination?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit">Delete</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6">No destinations added yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{ $destinations->links() }}
        </section>

    </div>
</main>

@endsection
