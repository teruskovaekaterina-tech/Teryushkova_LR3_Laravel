<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ApiTokenController extends Controller
{
    public function index(Request $request): View
    {
        $tokens = $request->user()->tokens()
            ->where('revoked', false)
            ->where('expires_at', '>', now())
            ->latest('created_at')
            ->get();

        return view('profile.api', compact('tokens'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:80'],
        ]);

        $accessToken = $request->user()->createToken($data['name'])->accessToken;

        return redirect()->route('profile.api')
            ->with('new_api_token', $accessToken)
            ->with('status', 'OAuth2-токен создан. Скопируйте его сейчас.');
    }

    public function destroy(Request $request, string $token): RedirectResponse
    {
        $personalToken = $request->user()->tokens()->findOrFail($token);
        $personalToken->revoke();

        return redirect()->route('profile.api')->with('status', 'Токен отозван.');
    }
}
