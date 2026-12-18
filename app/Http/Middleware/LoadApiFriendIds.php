<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class LoadApiFriendIds
{
    public function handle(Request $request, Closure $next): Response
    {
        $friendIds = $request->user()->friends()
            ->pluck('users.id')
            ->map(fn ($id) => (int) $id)
            ->all();

        $request->attributes->set('api_friend_ids', $friendIds);

        return $next($request);
    }
}
