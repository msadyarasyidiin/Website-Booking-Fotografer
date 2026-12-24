<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class ImanAccess
{
    public function handle(Request $r, Closure $next, string $role = 'either')
    {
        if (! $r->user()) {
            if ($r->isMethod('GET')) {
                $r->session()->put('url.intended', $r->fullUrl());
            }

            return to_route('iman.login');
        }
        $admin = (bool) $r->user()->iman_admin;
        abort_if(($role === 'admin' && ! $admin) || ($role === 'customer' && $admin), 403);
        $booking = $r->route('booking');
        abort_if($booking && ! $admin && (int) $booking->user_id !== (int) $r->user()->id, 403);

        return $next($r);
    }
}
