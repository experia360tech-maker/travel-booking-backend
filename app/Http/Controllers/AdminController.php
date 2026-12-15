<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

class AdminController extends Controller
{
    public function login()
    {
        return view('admin.login');
    }

    public function authenticate(Request $request)
    {
        $data = $request->validate(['email' => 'required|email', 'password' => 'required|string']);
        $data['email'] = strtolower($data['email']);
        if (! Auth::attempt($data + ['is_admin' => true])) {
            return back()->withErrors(['email' => 'Check your credentials and admin access.'])->onlyInput('email');
        }
        $request->session()->regenerate();

        return redirect()->intended('/admin');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/admin/login');
    }

    private function inventory(Request $request): array
    {
        $data = $request->validate([
            'fare' => 'required|numeric|decimal:0,2|min:0.01|max:3000000',
            'available' => 'required|integer|min:0|max:10000',
        ]);

        return ['fare_paise' => (int) round($data['fare'] * 100), 'available' => $data['available']];
    }

    public function createTrip(Request $request)
    {
        abort_unless($request->user()->is_admin, 403);
        $inventory = $this->inventory($request);
        $data = $request->validate([
            'mode' => 'required|in:flight,bus,train',
            'origin' => 'required|string|max:64',
            'destination' => 'required|string|max:64',
            'departure' => 'required|date_format:Y-m-d\TH:i',
            'minutes' => 'required|integer|min:1|max:10080',
        ]);
        $origin = \Illuminate\Support\Str::lower($data['origin']);
        $destination = \Illuminate\Support\Str::lower($data['destination']);
        $zone = ['dubai' => 'Asia/Dubai', 'singapore' => 'Asia/Singapore'][$origin] ?? 'Asia/Kolkata';
        $start = \Carbon\CarbonImmutable::parse($data['departure'], $zone);
        if ($origin === $destination || ! $start->isFuture()) {
            return back()->withInput()->withErrors(['trip' => 'Choose different cities and a future departure.']);
        }
        try {
            DB::table('trips')->insert($inventory + [
                'mode' => $data['mode'], 'origin' => $origin, 'destination' => $destination,
                'departure_date' => $start->toDateString(), 'departure_utc' => $start->utc(),
                'arrival_utc' => $start->utc()->addMinutes((int) $data['minutes']),
            ]);
        } catch (\Illuminate\Database\UniqueConstraintViolationException) {
            return back()->withInput()->withErrors(['trip' => 'This route already has a departure for that mode and date.']);
        }

        return redirect('/admin/trips?date='.$start->toDateString())->with('notice', 'Trip published.');
    }

    public function updateTrip(Request $request, int $id)
    {
        abort_unless($request->user()->is_admin, 403);
        $inventory = $this->inventory($request);
        $request->validate(['previous' => 'required|integer', 'previous_fare' => 'required|integer']);
        $updated = DB::table('trips')->where('id', $id)->where('departure_utc', '>', now())
            ->where('available', $request->integer('previous'))->where('fare_paise', $request->integer('previous_fare'))
            ->update($inventory);

        return $updated ? back()->with('notice', 'Inventory saved.')
            : back()->withErrors(['trip' => 'Trip changed or departed. Review the latest values.']);
    }

    public function removeTrip(Request $request, int $id)
    {
        abort_unless($request->user()->is_admin, 403);
        $removed = DB::table('trips')->where('id', $id)->where('departure_utc', '>', now())
            ->whereNotIn('id', DB::table('bookings')->select('trip_id'))->delete();

        return $removed ? back()->with('notice', 'Trip removed.')
            : back()->withErrors(['trip' => 'Only upcoming trips without booking history can be removed.']);
    }

    public function cancelBooking(Request $request, string $id)
    {
        abort_unless($request->user()->is_admin, 403);
        $booking = DB::table('bookings')->find($id);
        abort_unless($booking, 404);
        try {
            $names = json_decode(Crypt::decryptString($booking->passengers), true, flags: JSON_THROW_ON_ERROR);
            \App\BookingCancellation::run($id, $booking->trip_id, count($names));
        } catch (DecryptException | \JsonException) {
            return back()->withErrors(['booking' => 'Passenger data unavailable. No changes made.']);
        }

        return back()->with('notice', 'Booking cancelled.');
    }

    public function createUser(Request $request)
    {
        abort_unless($request->user()->is_admin, 403);
        if (is_string($request->input('email'))) {
            $request->merge(['email' => strtolower($request->input('email'))]);
        }
        $data = $request->validateWithBag('account', [
            'role' => 'required|string|in:admin,traveller',
            'name' => 'required|string|max:100',
            'email' => 'required|string|email|max:255|unique:users,email',
            'password' => 'required|string|min:12|max:72|confirmed',
            'current_password' => 'exclude_unless:role,admin|required|string|current_password:web',
        ]);

        $user = new \App\Models\User(\Illuminate\Support\Arr::only($data, ['name', 'email', 'password']));
        $user->is_admin = $data['role'] === 'admin';
        $user->save();

        return redirect('/admin/users?role='.$data['role'])
            ->with('notice', ($user->is_admin ? 'Admin' : 'Web app user').' created for '.$user->email.'.');
    }

    public function revoke(Request $request, int $id)
    {
        abort_unless($request->user()->is_admin, 403);
        DB::table('users')->where('id', $id)->where('is_admin', false)
            ->update(['api_token_hash' => null, 'api_token_expires_at' => null]);

        return back()->with('notice', 'Traveller session revoked.');
    }

    private function providerKey(Request $request, string $page): string
    {
        return 'admin-search:'.$request->user()->id.':'.$page;
    }

    public function searchProvider(Request $request, string $page)
    {
        abort_unless($request->user()->is_admin, 403);
        foreach (['origin', 'destination'] as $field) {
            if (is_string($request->input($field))) {
                $request->merge([$field => strtoupper($request->input($field))]);
            }
        }

        $flight = $page === 'flights';
        $result = $flight ? app(FlightOfferController::class)->search($request)
            : app(TrainController::class)->search($request);
        if ($result instanceof \Illuminate\Http\JsonResponse) {
            $body = $result->getData(true);
            if (!$result->isSuccessful()) {
                return redirect('/admin/'.$page)->withInput()->withErrors(['provider' => $body['message']]);
            }
            $result = $body;
        }

        $items = $result[$flight ? 'offers' : 'trains'];
        $summary = [
            'filters' => $request->only($flight ? ['origin', 'destination', 'departure_date', 'adults']
                : ['origin', 'destination', 'departure_date', 'quota', 'match']),
            'time' => $result['searched_at'] ?? now()->toISOString(),
            'count' => count($items),
        ];
        $key = $this->providerKey($request, $page);
        $expires = now()->addMinutes(10);
        Cache::put($key, $summary + ['items' => $items], $expires);

        return redirect('/admin/'.$page);
    }

    public function dashboard(Request $request, string $page = 'overview')
{
    // Check admin access
    abort_unless($request->user()->is_admin, 403);

    if ($page === 'hotels') {
        return view('admin.dashboard', ['page' => $page,
            'configured' => filled(config('services.hotelbeds.key')) && filled(config('services.hotelbeds.secret')),
        ]);
    }

    // Map sidebar pages to travel modes
    $modePages = [
        'flights' => 'flight',
        'trains' => 'train',
        'buses' => 'bus',
    ];

    // Automatically filter trips by selected page
    if (isset($modePages[$page])) {
        $request->merge(['mode' => $modePages[$page]]);
    }

    // Validate request
    $request->validate([
        'q' => 'nullable|string|max:100',
        'role' => 'nullable|string|in:admin,traveller',
        'destination' => 'nullable|string|max:64',
        'mode' => 'nullable|in:flight,train,bus',
        'status' => 'nullable|in:reserved,cancelled',
        'user' => 'nullable|integer',
        'date' => 'nullable|date_format:Y-m-d'
    ]);

    // Keep the rest of your existing dashboard code below

        $now = now();
        $stats = DB::table('bookings')->selectRaw('count(*) as total, count(cancelled_at) as cancelled, sum(case when cancelled_at is null then total_paise else 0 end) as amount')->first();
        $users = DB::table('users')->count();
        $insights = $page === 'overview' ? (new \App\DashboardInsights)->overview($request) : [];
        $cities = ($insights['destinations'] ?? collect())->take(5)
            ->map(fn ($count, $city) => (object) ['destination' => $city, 'reservations' => $count])->values();
        $departures = DB::table('trips')->where('departure_utc', '>', $now);
        $counts = (clone $departures)->selectRaw('mode,count(*) as num')->groupBy('mode')->pluck('num', 'mode');
        $customer = null;
        $query = $request->input('q');
        if ($page === 'users') {
            $rows = DB::table('users as u')->select('u.id', 'u.name', 'u.email', 'u.created_at', 'u.is_admin', 'u.api_token_expires_at')
                ->selectSub(DB::table('bookings')->selectRaw('count(*)')->whereColumn('user_id', 'u.id'), 'total')
                ->orderByDesc('u.id');
            if ($request->filled('role')) {
                $rows->where('u.is_admin', $request->input('role') === 'admin');
            }
            $fields = ['u.name', 'u.email'];
        } else {
          $rows = in_array($page, ['trips', 'flights', 'trains', 'buses'])
    ? $departures->orderBy('departure_utc')->orderBy('id')
    :
                DB::table('bookings as b')->join('trips', 'trips.id', '=', 'b.trip_id')->leftJoin('users as u', 'u.id', '=', 'b.user_id')
                    ->select('trips.*', 'b.id as reference', 'b.user_id', 'b.passengers', 'b.total_paise', 'b.created_at', 'b.cancelled_at', 'u.name', 'u.email')
                    ->orderByDesc('b.created_at')->orderByDesc('b.id');
            $fields = ['origin', 'destination'];
            if ($page === 'bookings') {
                $fields = array_merge($fields, ['u.email', 'u.name', 'b.id']);
                if ($request->filled('destination')) {
                    $rows->where('trips.destination', $request->input('destination'));
                }
                if ($request->filled('user')) {
                    $customer = DB::table('users')->find($request->integer('user'), ['id', 'name', 'email', 'created_at']);
                    abort_unless($customer, 404);
                    $rows->where('b.user_id', $customer->id);
                }
                if ($request->filled('status')) {
                    $rows->whereNull('cancelled_at', 'and', $request->status === 'cancelled');
                }
            }
            if ($request->filled('mode')) {
                $rows->where('mode', $request->mode);
            }
            if ($request->filled('date')) {
                $rows->where('departure_date', $request->input('date'));
            }
        }
        if ($request->filled('q')) {
            $rows->where(function ($builder) use ($fields, $query) {
                foreach ($fields as $field) {
                    $builder->orWhere($field, 'like', "%$query%");
                }
            });
        }
        $rows = $rows->paginate($page === 'overview' ? 5 : 12)->withQueryString();
        if ($page === 'bookings') {
            foreach ($rows as $row) {
                try {
                    $row->names = json_decode(Crypt::decryptString($row->passengers), true);
                } catch (DecryptException) {
                    $row->names = ['Passenger data unavailable'];
                }
            }
        }
        $upcoming = $page === 'overview' ? $departures->orderBy('departure_utc')->orderBy('id')->limit(5)->get() : [];

        $providers = [];
        foreach (['flights', 'trains'] as $source) {
            if ($page === 'overview' || $page === $source) {
                $providers[$source] = Cache::get($this->providerKey($request, $source));
            }
        }

        return view('admin.dashboard',compact('insights','cities','providers','page','stats','users','counts','customer','rows','upcoming'));
    }
}
