<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Laravel\Socialite\Facades\Socialite;
use App\Models\User;
use Illuminate\Support\Facades\Auth;

class MicrosoftController extends Controller
{
    public function redirectToMicrosoft()
    {
        return Socialite::driver('microsoft')->stateless()->redirect();
    }

    public function handleMicrosoftCallback()
    {
        try {
            $msUser = Socialite::driver('microsoft')->stateless()->user();

            $user = User::where('email', $msUser->getEmail())->first();

            if (!$user) {
                return redirect()->to(env('FRONTEND_URL') . "/login?message=" . urlencode('Account not found'));
            }

            Auth::login($user);

            $fullToken = $user->createToken('MicrosoftToken')->plainTextToken;
            $plainToken = explode('|', $fullToken)[1];

            return redirect()->to(env('FRONTEND_URL') . "/login/{$plainToken}");
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Microsoft login failed',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}
