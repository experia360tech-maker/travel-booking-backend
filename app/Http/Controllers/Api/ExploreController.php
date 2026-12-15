<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Destination;

class ExploreController extends Controller
{
    public function index()
    {
        $destinations = Destination::where('status', 'published')
            ->orderByDesc('is_featured')
            ->orderBy('sort_order')
            ->paginate(12);

        $destinations->getCollection()->transform(function ($destination) {
            $destination->cover_image_url = $destination->cover_image
                ? asset('storage/' . $destination->cover_image)
                : null;

            return $destination;
        });

        return response()->json([
            'success' => true,
            'message' => 'Destinations fetched successfully.',
            'data' => $destinations->items(),
            'pagination' => [
                'current_page' => $destinations->currentPage(),
                'last_page' => $destinations->lastPage(),
                'per_page' => $destinations->perPage(),
                'total' => $destinations->total(),
            ],
        ]);
    }

    public function show(string $slug)
    {
        $destination = Destination::where('slug', $slug)
            ->where('status', 'published')
            ->first();

        if (!$destination) {
            return response()->json([
                'success' => false,
                'message' => 'Destination not found.',
            ], 404);
        }

        $destination->cover_image_url = $destination->cover_image
            ? asset('storage/' . $destination->cover_image)
            : null;

        return response()->json([
            'success' => true,
            'message' => 'Destination details fetched successfully.',
            'data' => $destination,
        ]);
    }
}
