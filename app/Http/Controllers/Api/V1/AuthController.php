<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Auth\Events\Registered;
use Illuminate\Auth\Events\Verified;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;

class AuthController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | API Response Helper
    |--------------------------------------------------------------------------
    */

    private function response(
        string $message,
        mixed $data = null,
        int $status = 200
    ) {
        return response()->json([
            'success' => $status < 400,
            'message' => $message,
            'data' => $data,
        ], $status);
    }

    /*
    |--------------------------------------------------------------------------
    | Register
    |--------------------------------------------------------------------------
    */

    public function register(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => [
                'required',
                'confirmed',
                PasswordRule::min(8)->letters()->numbers(),
            ],
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => $validated['password'],
        ]);

        event(new Registered($user));

        $token = $user->createToken(
            $request->input('device_name', 'api-client'),
            ['*'],
            now()->addDays(30)
        );

        return $this->response('Registration successful.', [
            'user' => $user,
            'token' => $token->plainTextToken,
            'token_type' => 'Bearer',
        ], 201);
    }

    /*
    |--------------------------------------------------------------------------
    | Login
    |--------------------------------------------------------------------------
    */

    public function login(Request $request)
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
            'device_name' => ['nullable', 'string', 'max:255'],
        ]);

        $user = User::where('email', $validated['email'])->first();

        if (!$user || !Hash::check(
            $validated['password'],
            $user->password
        )) {
            return $this->response(
                'Invalid email or password.',
                null,
                401
            );
        }

        $token = $user->createToken(
            $validated['device_name'] ?? 'api-client',
            ['*'],
            now()->addDays(30)
        );

        return $this->response('Login successful.', [
            'user' => $user,
            'token' => $token->plainTextToken,
            'token_type' => 'Bearer',
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Logout Current Device
    |--------------------------------------------------------------------------
    */

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return $this->response('Successfully logged out.');
    }

    /*
    |--------------------------------------------------------------------------
    | Logout All Devices
    |--------------------------------------------------------------------------
    */

    public function logoutAll(Request $request)
    {
        $request->user()->tokens()->delete();

        return $this->response(
            'Successfully logged out from all devices.'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Authenticated User
    |--------------------------------------------------------------------------
    */

    public function me(Request $request)
    {
        return $this->response(
            'Authenticated user retrieved successfully.',
            $request->user()
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Update Profile
    |--------------------------------------------------------------------------
    */

    
    public function updateProfile(Request $request)
    {
        $user = $request->user();

        $validated = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'email' => [
                'sometimes',
                'required',
                'email',
                'max:255',
                'unique:users,email,' . $user->id,
            ],
        ]);

        $emailChanged = isset($validated['email'])
            && $validated['email'] !== $user->email;

        if ($emailChanged) {
            $validated['email_verified_at'] = null;
        }

        $user->update($validated);

        if ($emailChanged) {
            $user->sendEmailVerificationNotification();
        }

        return $this->response(
            'Profile updated successfully.',
            $user->fresh()
        );
    }


    /*
    |--------------------------------------------------------------------------
    | Change Password
    |--------------------------------------------------------------------------
    */

    public function changePassword(Request $request)
    {
        $validated = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => [
                'required',
                'confirmed',
                PasswordRule::min(8)->letters()->numbers(),
            ],
        ]);

        $user = $request->user();

        if (!Hash::check(
            $validated['current_password'],
            $user->password
        )) {
            return $this->response(
                'Current password is incorrect.',
                null,
                422
            );
        }

        $user->update([
            'password' => $validated['password'],
        ]);

        // Revoke every existing token.
        $user->tokens()->delete();

        // Issue a replacement token for the current device.
        $token = $user->createToken(
            'password-change',
            ['*'],
            now()->addDays(30)
        );

        return $this->response(
            'Password changed successfully.',
            [
                'token' => $token->plainTextToken,
                'token_type' => 'Bearer',
            ]
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Forgot Password
    |--------------------------------------------------------------------------
    */

    public function forgotPassword(Request $request)
    {
        $request->validate([
            'email' => ['required', 'email'],
        ]);

        $status = Password::sendResetLink(
            $request->only('email')
        );
        
        if (in_array($status, [
            Password::RESET_LINK_SENT,
            Password::INVALID_USER,
        ])) {
            return $this->response(
                'If the account exists, a password reset link has been sent.'
            );
        }
        
        return $this->response(
            'Unable to process your request. Please try again later.',
            null,
            422
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Reset Password
    |--------------------------------------------------------------------------
    */

    public function resetPassword(Request $request)
    {
        $validated = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email'],
            'password' => [
                'required',
                'confirmed',
                PasswordRule::min(8)->letters()->numbers(),
            ],
        ]);

        $status = Password::reset(
            $request->only(
                'email',
                'password',
                'password_confirmation',
                'token'
            ),
            function (User $user, string $password) {
                $user->forceFill([
                    'password' => $password,
                    'remember_token' => Str::random(60),
                ])->save();

                // Invalidate all existing sessions/tokens.
                $user->tokens()->delete();

                event(new \Illuminate\Auth\Events\PasswordReset($user));
            }
        );

        if ($status === Password::PASSWORD_RESET) {
            return $this->response(
                'Password reset successfully. Please log in again.'
            );
        }

        return $this->response(
            'Invalid or expired password reset token.',
            null,
            422
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Send Email Verification
    |--------------------------------------------------------------------------
    */

    public function resendVerification(Request $request)
    {
        $user = $request->user();

        if ($user->hasVerifiedEmail()) {
            return $this->response('Email already verified.');
        }

        $user->sendEmailVerificationNotification();

        return $this->response(
            'Verification email sent successfully.'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Verify Email
    |--------------------------------------------------------------------------
    */

    public function verifyEmail(Request $request, string $id, string $hash)
    {
        $user = User::find($id);

        if (!$user) {
            return $this->response(
                'User not found.',
                null,
                404
            );
        }

        if (!hash_equals(
            $hash,
            sha1($user->getEmailForVerification())
        )) {
            return $this->response(
                'Invalid verification link.',
                null,
                403
            );
        }

        if ($user->hasVerifiedEmail()) {
            return $this->response('Email already verified.');
        }

        if ($user->markEmailAsVerified()) {
            event(new Verified($user));
        }

        return $this->response(
            'Email verified successfully.'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | List Active Tokens
    |--------------------------------------------------------------------------
    */

    public function tokens(Request $request)
    {
        $tokens = $request->user()->tokens()->get([
            'id',
            'name',
            'abilities',
            'last_used_at',
            'created_at',
            'expires_at',
        ]);

        return $this->response(
            'Active tokens retrieved successfully.',
            $tokens
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Revoke A Specific Token
    |--------------------------------------------------------------------------
    */

    public function revokeToken(Request $request, int $id)
    {
        $token = $request->user()
            ->tokens()
            ->where('id', $id)
            ->first();

        if (!$token) {
            return $this->response(
                'Token not found.',
                null,
                404
            );
        }

        $token->delete();

        return $this->response(
            'Token revoked successfully.'
        );
    }
}
