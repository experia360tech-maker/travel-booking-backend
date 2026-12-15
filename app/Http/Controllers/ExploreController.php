<?php

namespace App\Http\Controllers;

use App\Models\Destination;

class ExploreController extends Controller
{
    public function index()
    {
        $destinations = Destination::where('status', 'published')
            ->orderByDesc('is_featured')
            ->orderBy('sort_order')
            ->paginate(12);

        return view('explore.index', compact('destinations'));
    }

    public function show(string $slug)
    {
        $destination = Destination::where('slug', $slug)
            ->where('status', 'published')
            ->firstOrFail();

        return view('explore.show', compact('destination'));
    }
}