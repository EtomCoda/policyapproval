<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Laravel\Socialite\Facades\Socialite;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class GoogleController extends Controller
{
    /**
     * Redirect to Google for authentication
     */
    public function redirectToGoogle()
    {
        return Socialite::driver('google')->stateless()->redirect();
    }

    /**
     * Handle Google OAuth callback
     */
    public function handleGoogleCallback()
    {
        try {
            $googleUser = Socialite::driver('google')->stateless()->user();

            // Check if user exists
            $user = User::where('email', $googleUser->getEmail())->first();

            if (!$user) {
               /*  return response()->json([
                    'message' => 'Invalid credentials. Account not linked.',
                    'status' => 401,
                ], 401); */

                return redirect()->to(env('FRONTEND_URL') . "/login?message=" . urlencode('Account not found'));
            }

            // Log in the user
            Auth::login($user);

            // Generate token
            $fullToken = $user->createToken('GoogleToken')->plainTextToken;
			$plainToken = explode('|', $fullToken)[1];
        
        	// Redirect frontend with token
           return redirect()->to(env('FRONTEND_URL') . "/login/{$plainToken}");

            /*return response()->json([
                'token' => $token,
                //'user' => $user,
            ], 200);*/

        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Authentication failed.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}
