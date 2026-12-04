<?php

namespace App\Http\Middleware;

use App\Models\Order;
use Closure;
use Illuminate\Http\Request;

class BillingAccess
{
    public function handle(Request $request, Closure $next, string $scope = 'owner')
    {
        if (!in_array($request->user()->role, ['admin', 'pegawai'], true)) {
            abort_if($scope === 'staff', 403);
            abort_unless(Order::whereKey($request->route('id'))->where('client_id', $request->user()->id)->exists(), 404);
        }
        return $next($request);
    }
}
