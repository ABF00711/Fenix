<?php

namespace App\Http\Middleware;


use App;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Carbon;
use App\Models\User;
use App\Models\LoginLog;

class ApiMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $username =  $request->input('username');
        $password =  $request->input('password');
        // Verify credentials
        $check_access = checkUserAccess($username, $password);
        if (!$check_access) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized access'], 401);
        }

        $user = User::where('username', $username)->first();

        if (!$user || $user->status != 1) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized access'], 401);
        }

        // Managers (admin, reseller, subreseller) don't need an active subscription
        if (!$user->is_manager) {
            $subscriptionEndDate = $user->latest_subscription_end_date;
            if ($subscriptionEndDate === null || Carbon::parse($subscriptionEndDate)->lt(Carbon::now())) {
                return response()->json(['status' => 'error', 'message' => 'Unauthorized access'], 401);
            }
        }

        // Log login attempts for user_home_data endpoint
        if ($request->is('api/user_home_data')) {
            $loginLog = LoginLog::where('user_id', $user->user_id)
                ->where('ip_address', $request->ip())
                ->where('created_at', 'LIKE', date('Y-m-d') . '%')
                ->where('user_agent', $request->userAgent())
                ->first();
            if ($loginLog == null) {
                $loginLog = new LoginLog();
                $loginLog->username = $username;
                $loginLog->user_id = $user->user_id;
                $loginLog->success = true;
                $loginLog->ip_address = $request->ip();
                $loginLog->user_agent = $request->userAgent();
                $loginLog->save();
            }
        }

        return $next($request);
    }
}
