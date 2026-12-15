<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Destination;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ExploreController extends Controller
{
    public function index()
    {
        $destinations = Destination::latest()->paginate(10);

        return view('admin.explore.index', [
            'destinations' => $destinations,
            'page' => 'explore',
        ]);
    }

    public function create()
    {
        return view('admin.explore.create', [
            'page' => 'explore',
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'country' => ['required', 'string', 'max:100'],
            'state' => ['nullable', 'string', 'max:100'],
            'city' => ['nullable', 'string', 'max:100'],
            'short_description' => ['nullable', 'string', 'max:500'],
            'description' => ['nullable', 'string'],
            'cover_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'best_time_to_visit' => ['nullable', 'string', 'max:255'],
            'status' => ['required', 'in:draft,published'],
            'is_featured' => ['nullable', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
        ]);

        $validated['slug'] = Str::slug($validated['name']);
        $validated['is_featured'] = $request->boolean('is_featured');
        $validated['sort_order'] = $validated['sort_order'] ?? 0;

        if ($request->hasFile('cover_image')) {
            $validated['cover_image'] = $request->file('cover_image')
                ->store('destinations', 'public');
        }

        if ($validated['status'] === 'published') {
            $validated['published_at'] = now();
        }

        Destination::create($validated);

        return redirect()
            ->route('admin.explore.index')
            ->with('success', 'Destination created successfully.');
    }

    public function edit(Destination $destination)
    {
        return view('admin.explore.edit', [
            'destination' => $destination,
            'page' => 'explore',
        ]);
    }

    public function update(Request $request, Destination $destination)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'country' => ['required', 'string', 'max:100'],
            'state' => ['nullable', 'string', 'max:100'],
            'city' => ['nullable', 'string', 'max:100'],
            'short_description' => ['nullable', 'string', 'max:500'],
            'description' => ['nullable', 'string'],
            'cover_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'best_time_to_visit' => ['nullable', 'string', 'max:255'],
            'status' => ['required', 'in:draft,published'],
            'is_featured' => ['nullable', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
        ]);

        $validated['slug'] = Str::slug($validated['name']);
        $validated['is_featured'] = $request->boolean('is_featured');
        $validated['sort_order'] = $validated['sort_order'] ?? 0;

        if ($request->hasFile('cover_image')) {
            if ($destination->cover_image) {
                Storage::disk('public')->delete($destination->cover_image);
            }

            $validated['cover_image'] = $request->file('cover_image')
                ->store('destinations', 'public');
        } else {
            unset($validated['cover_image']);
        }

        if ($validated['status'] === 'published') {
            $validated['published_at'] = $destination->published_at ?? now();
        } else {
            $validated['published_at'] = null;
        }

        $destination->update($validated);

        return redirect()
            ->route('admin.explore.index')
            ->with('success', 'Destination updated successfully.');
    }

    public function destroy(Destination $destination)
    {
        if ($destination->cover_image) {
            Storage::disk('public')->delete($destination->cover_image);
        }

        $destination->delete();

        return redirect()
            ->route('admin.explore.index')
            ->with('success', 'Destination deleted successfully.');
    }
}
