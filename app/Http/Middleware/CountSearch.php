<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CountSearch
{
    public function handle(Request $request, Closure $next)
    {
        $response = $next($request);
        if ($response->isSuccessful() && $request->filled('destination')) {
            $destination = $request->string('destination')->lower()->toString();
            if ($request->is('api/v1/trips') && !DB::table('trips')->where('destination', $destination)->exists()) {
                return $response;
            }
            DB::table('destination_searches')->upsert(
                [['destination' => $destination, 'hits' => 1]],
                ['destination'], ['hits' => DB::raw('hits + 1')]
            );
        }

        return $response;
    }
}
