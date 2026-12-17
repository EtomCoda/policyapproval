<?php

namespace App\Http\Controllers;

use App\Http\Resources\UserResource;
use App\Models\User;
use App\Models\UserRole;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Laravel\Sanctum\TransientToken;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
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
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users',
            'password' => 'required|string|min:8',
            'department_id' => 'nullable|exists:departments,id',
        ]);

        // Self-registered accounts start as plain policy authors; an
        // admin promotes them to sponsor/assurance/management later.
        $authorRole = UserRole::firstOrCreate(
            ['name' => 'user'],
            ['is_admin' => false]
        );

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'user_role_id' => $authorRole->id,
            'department_id' => $validated['department_id'] ?? null,
        ]);

        return (new UserResource($user->load(['userRole', 'department'])))
            ->response()->setStatusCode(201);
    }

    public function verifyEmail($id)
    {
        $user = User::findOrFail($id);

        if (! $user->email_verified_at) {
            $user->forceFill(['email_verified_at' => now()])->save();
        }

        return response()->json(['message' => 'Email verified successfully.']);
    }

    public function resendVerificationEmail($id)
    {
        User::findOrFail($id);

        return response()->json(['message' => 'Verification email has been resent.']);
    }

    public function forgotPassword(Request $request)
    {
        $request->validate(['email' => 'required|email']);

        Password::broker()->sendResetLink($request->only('email'));

        // Generic response regardless of whether the account exists.
        return response()->json([
            'message' => 'If an account with that email exists, a password reset link has been sent.',
        ]);
    }

    public function resetPassword(Request $request)
    {
        $validated = $request->validate([
            'token' => 'required|string',
            'email' => 'required|email',
            'password' => 'required|string|min:8',
        ]);

        if ($request->filled('password_confirmation')
            && $request->input('password_confirmation') !== $validated['password']) {
            return response()->json([
                'message' => 'Validation failed',
                'errors' => ['password_confirmation' => ['The password confirmation does not match.']],
                'status' => 422,
            ], 422);
        }

        $status = Password::broker()->reset(
            $validated,
            function (User $user, string $password) {
                $user->forceFill([
                    'password' => Hash::make($password),
                    'remember_token' => Str::random(60),
                ])->save();

                // Revoke existing API tokens so old sessions cannot continue.
                $user->tokens()->delete();

                event(new PasswordReset($user));
            }
        );

        if ($status !== Password::PASSWORD_RESET) {
            return response()->json([
                'message' => __($status),
                'status' => 422,
            ], 422);
        }

        return response()->json(['message' => 'Password reset successfully.']);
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

            return response()->json([
                'token' => $token,
                'user' => new UserResource($user->load(['userRole', 'department'])),
            ], 200);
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
