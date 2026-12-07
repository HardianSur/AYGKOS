<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RedirectCustomerFromSettings
{
    /**
     * Send Customers to their account page instead of the settings area.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()?->role?->name === 'customer') {
            return to_route('customer.profile.edit');
        }

        return $next($request);
    }
}
