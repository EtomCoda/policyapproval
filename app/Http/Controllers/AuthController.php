<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Laravel\Sanctum\TransientToken;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    /**
     * @OA\Get(
     *     path="/api/departments",
     *     tags={"Departments"},
     *     summary="Get list of departments",
     *     description="Returns all departments",
     *     @OA\Response(
     *         response=200,
     *         description="Successful operation"
     *     )
     * )
     */
    /**
     * @OA\Post(
     *     path="/api/auth/register",
     *  tags={"Auth"},
     *  summary="Register a new user",
     * *  description="Creates a new user and returns the user object",
     *  security={},
     * *  @OA\RequestBody(
     *   required=true,
     *  *   @OA\JsonContent(
     *     required={"name", "email", "password"},
     *    @OA\Property(property="name", type="string"),
     *  @OA\Property(property="email", type="string", format="email"),
     *   @OA\Property(property="password", type="string", format="password")
     *   )
     *  ),
     * *  @OA\Response(
     *   response=201,
     *  *  description="User created successfully",
     * *  @OA\JsonContent(
     *   @OA\Property(property="id", type="integer"),
     *  @OA\Property(property="name", type="string"),
     *      @OA\Property(property="email", type="string", format="email"),
     *  @OA\Property(property="created_at", type="string", format="date-time"),
     * *  @OA\Property(property="updated_at", type="string", format="date-time")
     *  )
     *  *  ),
     * *  @OA\Response(
     *  response=422,
     * *  description="Validation error",
     *  *  @OA\JsonContent(
     *   @OA\Property(property="message", type="string"),
     *  *  @OA\Property(property="errors", type="object"),
     * *  @OA\Property(property="status", type="integer")
     * *  )
     *  )
     * *  )
     *  */

    public function register(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string',
            'email' => 'required|email|unique:users',
            'password' => 'required|min:6',
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
        ]);

        return response()->json($user, 201);
    }

    public function login(Request $request)
    {
        try {
            $credentials = $request->validate([
                'email' => 'required|email',
                'password' => 'required',
            ]);
        } catch (ValidationException $e) {
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $e->errors(),
                'status' => 422,
            ], 422);
        }

        if (Auth::attempt($credentials)) {
            $user = Auth::user();
            $token = $user->createToken('authToken')->plainTextToken;

            return response()->json(['token' => $token], 200);
        }

        return response()->json([
            'message' => 'Invalid credentials',
            'status' => 401,
        ], 401);
    }
    public function logout(Request $request)
    {
        // Revoke the current user's token
        //$request->user()->currentAccessToken()->delete();
        /*$request->session()->invalidate();
        $request->session()->regenerateToken();*/

        $user = $request->user();

        // Handle token-based logout (e.g., Postman, mobile app)
        $token = $user->currentAccessToken();
        if ($token && !($token instanceof TransientToken)) {
            $token->delete();
        }

        // Handle cookie-based logout (e.g., React SPA)
        if (Auth::guard('web')->check()) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }


        return response()->json([
            'message' => 'Logged out successfully',
            'status' => 200,
        ], 200);
    }
}
