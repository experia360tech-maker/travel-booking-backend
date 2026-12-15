
@extends('admin.layout')

@section('content')

@include('admin.partials.sidebar')

<main class="app">

    <header>
        <span>Workspace / Explore Management / <b>Edit Destination</b></span>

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
                <h1>Edit Destination</h1>
                <p>Update your destination information.</p>

                <a href="{{ route('admin.explore.index') }}">
                    ← Back to Explore
                </a>
            </div>
        </div>

        @if(session('success'))
            <section class="profile">
                {{ session('success') }}
            </section>
        @endif

        @if($errors->any())
            <section class="profile">
                <ul>
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </section>
        @endif

        <section>
            <div class="heading">
                <h2>Destination Details</h2>
                <small>Editing: {{ $destination->name }}</small>
            </div>

      <form
    action="{{ route('admin.explore.update', $destination) }}"
    method="POST"
    enctype="multipart/form-data"
    class="destination-form"
>
    @csrf
    @method('PUT')

                <div class="form-grid">

                    <div class="form-field">
                        <label>Destination Name</label>
                        <input type="text" name="name"
                            value="{{ old('name', $destination->name) }}" required>
                    </div>

                    <div class="form-field">
                        <label>Slug</label>
                        <input type="text" name="slug"
                            value="{{ old('slug', $destination->slug) }}" required>
                    </div>

                    <div class="form-field">
                        <label>Country</label>
                        <input type="text" name="country"
                            value="{{ old('country', $destination->country) }}" required>
                    </div>

                    <div class="form-field">
                        <label>State</label>
                        <input type="text" name="state"
                            value="{{ old('state', $destination->state) }}">
                    </div>

                    <div class="form-field">
                        <label>City</label>
                        <input type="text" name="city"
                            value="{{ old('city', $destination->city) }}">
                    </div>

                    <div class="form-field">
                        <label>Best Time to Visit</label>
                        <input type="text" name="best_time_to_visit"
                            value="{{ old('best_time_to_visit', $destination->best_time_to_visit) }}">
                    </div>

                  <div class="form-field full-width">
    <label>Short Description</label>
    <textarea name="short_description" rows="4">{{ old('short_description', $destination->short_description) }}</textarea>
</div>

<div class="form-field full-width">
    <label>Full Description</label>
    <textarea name="description" rows="12">{{ old('description', $destination->description) }}</textarea>
</div>

                  <div class="form-field full-width">
    <label>Destination Cover Image</label>

    @if($destination->cover_image)
        <img
            id="cover-preview"
            src="{{ asset('storage/' . $destination->cover_image) }}"
            alt="{{ $destination->name }}"
            style="width:220px;height:130px;object-fit:cover;border-radius:12px;margin-bottom:12px;"
        >
    @else
        <img
            id="cover-preview"
            alt="Image preview"
            style="display:none;width:220px;height:130px;object-fit:cover;border-radius:12px;"
        >
    @endif

    <input type="file" name="cover_image"
        accept="image/jpeg,image/png,image/webp">

    <small>Allowed: JPG, PNG, WEBP. Maximum size: 5 MB.</small>
</div>

                    <div class="form-field">
                        <label>Sort Order</label>
                        <input type="number" name="sort_order"
                            value="{{ old('sort_order', $destination->sort_order) }}">
                    </div>

                    <div class="form-field">
                        <label>Status</label>
                        <select name="status" required>
                            <option value="draft" @selected(old('status', $destination->status) === 'draft')>
                                Draft
                            </option>
                            <option value="published" @selected(old('status', $destination->status) === 'published')>
                                Published
                            </option>
                        </select>
                    </div>

                  <div class="form-field checkbox-field">
    <label>
        <input type="checkbox" name="is_featured" value="1"
            @checked(old('is_featured', $destination->is_featured))>
        Show as featured
    </label>
</div>

                </div>

                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">
                        Update Destination
                    </button>

                    <a href="{{ route('admin.explore.index') }}">
                        Cancel
                    </a>
                </div>

            </form>
        </section>

    </div>
</main>

@endsection


<script>
document.querySelector('input[name="cover_image"]')
    ?.addEventListener('change', function () {
        const preview = document.getElementById('cover-preview');

        if (this.files && this.files[0]) {
            preview.src = URL.createObjectURL(this.files[0]);
            preview.style.display = 'block';
        }
    });
</script>