<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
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

    
public function dashboard(Request $request, string $page = 'overview')
{
    // Check admin access
    abort_unless($request->user()->is_admin, 403);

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
        'mode' => 'nullable|in:flight,train,bus',
        'status' => 'nullable|in:reserved,cancelled',
        'user' => 'nullable|integer',
        'date' => 'nullable|date_format:Y-m-d'
    ]);

    // Keep the rest of your existing dashboard code below

        $now = now();
        $stats = DB::table('bookings')->selectRaw('count(*) as total, count(cancelled_at) as cancelled, sum(case when cancelled_at is null then total_paise else 0 end) as amount')->first();
        $users = DB::table('users')->count();
        $departures = DB::table('trips')->where('departure_utc', '>', $now);
        $counts = (clone $departures)->selectRaw('mode,count(*) as num')->groupBy('mode')->pluck('num', 'mode');
        $customer = null;
        $query = $request->input('q');
        if ($page === 'users') {
            $rows = DB::table('users as u')->select('u.id', 'u.name', 'u.email', 'u.created_at', 'u.is_admin')
                ->selectSub(DB::table('bookings')->selectRaw('count(*)')->whereColumn('user_id', 'u.id'), 'total')
                ->orderByDesc('u.id');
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
                $rows->where('departure_date', $request->date);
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

        return view('admin.dashboard',compact('page','stats','users','counts','customer','rows','upcoming'));
    }
}
