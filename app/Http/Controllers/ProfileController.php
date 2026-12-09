<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use App\Services\PlatformSettingsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;
use Illuminate\View\View;

class ProfileController extends Controller
{
    /**
     * Display the user's profile form.
     */
    public function edit(Request $request, PlatformSettingsService $settings): View
    {
        return view('profile.edit', [
            'user' => $request->user(),
            'googleSearchConsoleCode' => $settings->get('google.search_console_verification', ''),
        ]);
    }

    public function updateGoogleSearchConsole(Request $request, PlatformSettingsService $settings): RedirectResponse
    {
        $data = $request->validate([
            'google_search_console_code' => ['nullable', 'string', 'max:255', 'regex:/^[A-Za-z0-9_-]+$/'],
        ]);

        $settings->update(['google.search_console_verification' => trim($data['google_search_console_code'] ?? '')]);

        return Redirect::route('profile.edit')->with('status', 'تم تحديث إعداد Google Search Console بنجاح.');
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        // Email is an immutable account identifier. Only explicitly allowed
        // profile fields are filled, even if a client submits email manually.
        $request->user()->fill($request->safe()->except(['email']));

        $request->user()->save();

        return Redirect::route('profile.edit')->with('status', 'profile-updated');
    }

    /**
     * Delete the user's account.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $request->validateWithBag('userDeletion', [
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();

        Auth::logout();

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }
}
