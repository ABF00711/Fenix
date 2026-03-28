<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Subscription;
use App\Models\Device;
use App\Models\CreditTransaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use App\Models\Menu;
use App\Models\Series;
use App\Models\Video;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Carbon;
class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $data = [];
        $user =  Auth::user();
        if ($user->role ==  'admin') {
            $data = $this->getAdminData();
            return Inertia::render('DashboardAdmin', ['data' => $data]);
        } else {
            $data = $this->getResellerData();
            return Inertia::render('Dashboard', ['data' => $data]);
        }
    }



    public function  getMenuData(Request $request)
    {
        $user =  Auth::user();
        $menus =  Menu::with(['items' => function ($query) {
            $query->orderBy('order', 'asc');
        }])
            ->whereNull('parent_id')
            ->where('active',1);
        if ($user->role == 'reseller')
            // Reseller ve: Home, Subreseller, Demo, Search and Import, Movie/VOD, Series, Movie Match, Notifications
            $menus = $menus->whereIn('uid', ['home', 'subreseller', 'test-users', 'import', 'movie_vod', 'series', 'movie_match', 'notifications']);
        else if ($user->role == 'subreseller')
            // Subreseller ve: Home, Demo, Search and Import, Movie/VOD, Series, Movie Match, Notifications
            $menus = $menus->whereIn('uid', ['home', 'test-users', 'import', 'movie_vod', 'series', 'movie_match', 'notifications']);
        $menus = $menus->orderBy('order', 'asc')
            ->get();
        if ($menus) return response()->json(['success' => true, 'data' => $menus]);
        else return response()->json(['success' => false, 'data' => []]);
    }

    private function getAdminData()
    {

        $total_users = User::where('role', 'user')->count();
        $total_resellers = User::where('role', 'reseller')->count();
        $total_subresellers = User::where('role', 'subreseller')->count();
        $expire_soon_count = User::where('role', 'user')->get()
            ->filter(function ($user) {
                return $user->latest_subscription_end_date &&
                    $user->latest_subscription_end_date->between(
                        now(),
                        now()->addDays(10)
                    );
            })
            ->count();
        $activate_users =  Subscription::where('status', 1)
            ->where('end_date', '>', now())
            ->groupBy('user_id')
            ->count();
        $expired_users =  Subscription::where('end_date', '<', now())
            ->groupBy('user_id')
            ->count();
        $trial_users = User::where('role','demo')->count();
        $total_movies = Video::with('file')->has('file')->count();
        $total_series = Series::count();

        $data['users'] = $total_users;
        $data['resellers'] = $total_resellers;
        $data['subresellers'] = $total_subresellers;
        $data['expire_soon_count'] = $expire_soon_count;
        $data['activate_users'] = $activate_users;
        $data['expired_users'] = $expired_users;
        $data['trial_users'] = $trial_users;
        $data['total_movies'] = $total_movies;
        $data['total_series'] = $total_series;
        return $data;
    }

    private function getResellerData()
    {
        $user =  Auth::user();

        // Para subresellers, solo ver usuarios directos
        // Para resellers, ver usuarios directos + usuarios de sus subresellers
        if ($user->role == 'subreseller') {
            $userIds = [$user->user_id];
        } else {
            // Reseller: incluir sus propios usuarios + usuarios de sus subresellers
            $subresellers = User::where('parent_id', $user->user_id)
                ->where('role', 'subreseller')
                ->pluck('user_id')
                ->toArray();
            $userIds = array_merge([$user->user_id], $subresellers);
        }

        $total_users = User::whereIn('role', ['user', 'client'])
            ->whereIn('parent_id', $userIds)
            ->count();

        $expire_soon_count = User::whereIn('role', ['user', 'client'])
            ->whereIn('parent_id', $userIds)
            ->get()
            ->filter(function ($user) {
                return $user->latest_subscription_end_date &&
                    $user->latest_subscription_end_date->between(
                        now(),
                        now()->addDays(10)
                    );
            })
            ->count();

        $activate_users =  Subscription::where('subscription.status', 1)
            ->join('user', 'user.user_id', 'subscription.user_id')
            ->where('subscription.end_date', '>', now())
            ->whereIn('parent_id', $userIds)
            ->groupBy('user.user_id')
            ->count();

        $expired_users =  Subscription::where('subscription.end_date', '<', now())
            ->join('user', 'user.user_id', 'subscription.user_id')
            ->whereIn('parent_id', $userIds)
            ->groupBy('user.user_id')
            ->count();

        $trial_users = User::where('role', 'demo')
            ->whereIn('parent_id', $userIds)
            ->count();

        $data['users'] = $total_users;
        $data['expire_soon_count'] = $expire_soon_count;
        $data['activate_users'] = $activate_users;
        $data['expired_users'] = $expired_users;
        $data['trial_users'] = $trial_users;

        return $data;
    }

    public function notification(Request $request)
    {
        // Redirect to notifications index
        return redirect()->route('notifications.index');
    }
}
