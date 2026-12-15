
@extends('admin.layout')

@section('content')

@include('admin.partials.sidebar')

<main class="app">

    <header>
        <span>Workspace / Explore Management / <b>Add Destination</b></span>

        <div>
            <button id="theme" type="button">Dark mode</button>
            <strong class="avatar">
                {{ Str::upper(Str::substr(auth()->user()->name, 0, 1)) }}
            </strong>
            {{ auth()->user()->name }}
        </div>
    </header>

    <div class="wrap">

        <div class="hero bp">
            <div class="intro">
                <span>Explore Management</span>
                <h1>Add Destination</h1>
                <p>Add a new travel destination to Wayline.</p>
                <a href="{{ route('admin.explore.index') }}">
                    ← Back to destinations
                </a>
            </div>
        </div>

        @if($errors->any())
            <section class="profile" role="alert">
                <ul>
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </section>
        @endif

        <section>
            <div class="heading">
                <h2>Destination Information</h2>
            </div>

  <form
    action="{{ route('admin.explore.store') }}"
    method="POST"
    enctype="multipart/form-data"
    class="destination-form"
>

    @csrf

    <div class="form-grid">

        <div class="form-field">
            <label>Destination Name *</label>
            <input type="text" name="name"
                   value="{{ old('name') }}"
                   placeholder="Example: Goa" required>
        </div>

        <div class="form-field">
            <label>Country *</label>
            <input type="text" name="country"
                   value="{{ old('country', 'India') }}"
                   placeholder="India" required>
        </div>

        <div class="form-field">
            <label>State</label>
            <input type="text" name="state"
                   value="{{ old('state') }}"
                   placeholder="Example: Maharashtra">
        </div>

        <div class="form-field">
            <label>City</label>
            <input type="text" name="city"
                   value="{{ old('city') }}"
                   placeholder="Example: Panaji">
        </div>

        <div class="form-field full-width">
            <label>Short Description</label>
            <textarea name="short_description" rows="3"
                      maxlength="500"
                      placeholder="A short introduction to this destination">{{ old('short_description') }}</textarea>
        </div>

        <div class="form-field full-width">
            <label>Full Description</label>
            <textarea name="description" rows="6"
                      placeholder="Write complete destination information">{{ old('description') }}</textarea>
        </div>

       <div class="form-field full-width">
    <label>Destination Cover Image</label>

    @if(!empty($destination?->cover_image))
     <img
    id="cover-preview"
    alt="Image preview"
    style="display:none;width:220px;height:130px;object-fit:cover;border-radius:12px;"
>
    @endif

    <input
        type="file"
        name="cover_image"
        accept="image/jpeg,image/png,image/webp"
    >

    <small>Allowed: JPG, PNG, WEBP. Maximum size: 5 MB.</small>
</div>

        <div class="form-field">
            <label>Best Time to Visit</label>
            <input type="text" name="best_time_to_visit"
                   value="{{ old('best_time_to_visit') }}"
                   placeholder="November to February">
        </div>

        <div class="form-field">
            <label>Display Status *</label>
            <select name="status" required>
                <option value="draft" @selected(old('status', 'draft') === 'draft')>Draft</option>
                <option value="published" @selected(old('status') === 'published')>Published</option>
            </select>
        </div>

        <div class="form-field">
            <label>Sort Order</label>
            <input type="number" name="sort_order"
                   value="{{ old('sort_order', 0) }}" min="0">
        </div>

        <div class="form-field checkbox-field">
            <label>
                <input type="checkbox" name="is_featured" value="1"
                       @checked(old('is_featured'))>
                Featured Destination
            </label>
        </div>

    </div>

    <div class="form-actions">
        <button type="submit">Save Destination</button>
        <a href="{{ route('admin.explore.index') }}">Cancel</a>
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