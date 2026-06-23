<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class AddRequestId
{
    public function handle(Request $request, Closure $next)
    {
        $requestId = Str::random(6);
        $request->attributes->set('request_id', $requestId);

        return $next($request);
    }
}