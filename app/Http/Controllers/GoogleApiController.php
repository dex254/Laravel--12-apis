<?php

namespace App\Http\Controllers;

use App\Models\Api;
use Illuminate\Support\Str;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Laravel\Socialite\Facades\Socialite;

class GoogleApiController extends Controller
{
    // Redirect to Google OAuth
    public function redirectToGoogle()
    {
        return Socialite::driver('google')->redirect();
    }

    // Handle callback from Google
    public function handleGoogleCallback()
    {
        try {
            $googleUser = Socialite::driver('google')->stateless()->user();

            // Find user by email
            $user = Api::where('email', $googleUser->getEmail())->first();

            if (!$user) {
                // Generate random password
                $randomPassword = Str::random(16);

                // Create new user
                $user = Api::create([
                    'name'       => $googleUser->getName(),
                    'email'      => $googleUser->getEmail(),
                    'google_id'  => $googleUser->getId(),
                    'profile'    => $googleUser->getAvatar(),
                    'password'   => Hash::make($randomPassword),
                    'status'     => 'active',
                ]);
            } else {
                // Update google_id if missing
                if (!$user->google_id) {
                    $user->google_id = $googleUser->getId();
                    $user->save();
                }
            }

            // 🔑 Always log into the api guard
            Auth::guard('api')->login($user, true);

            // Redirect to dashboard
            return redirect()->route('API.Dashboard');

        } catch (\Exception $e) {
            return redirect()->route('api')
                ->with('error', 'Unable to login using Google. Please try again.');
        }
    }
}
