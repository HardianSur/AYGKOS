<?php

namespace App\Http\Controllers\Settings;

use App\Actions\Profile\UpdateProfile;
use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\ProfileDeleteRequest;
use App\Http\Requests\Settings\ProfileUpdateRequest;
use App\Http\Requests\Settings\WhatsappChangeRequest;
use App\Models\User;
use App\Services\Otp\OtpService;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class ProfileController extends Controller
{
    public function __construct(private readonly OtpService $otpService) {}

    /**
     * Show the user's profile settings page.
     */
    public function edit(Request $request): Response
    {
        $user = $request->user();
        $pendingWhatsappNumber = $user instanceof User && $user->whatsapp_verified_at !== null
            ? $this->otpService->pendingNumber($user)
            : null;

        return Inertia::render('settings/profile', [
            'mustVerifyEmail' => $user instanceof MustVerifyEmail,
            'status' => $request->session()->get('status'),
            'pendingWhatsappNumber' => $pendingWhatsappNumber,
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request, UpdateProfile $updateProfile): RedirectResponse
    {
        /** @var UploadedFile|null $avatar */
        $avatar = $request->file('avatar');

        $stored = $updateProfile->handle(
            $request->user(),
            $request->safe()->except('avatar'),
            $avatar,
        );

        if (! $stored) {
            Inertia::flash('toast', [
                'type' => 'error',
                'message' => __('Your profile photo could not be saved.'),
            ]);

            return to_route('profile.edit');
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Profile updated.')]);

        return to_route('profile.edit');
    }

    /**
     * Kirim kode OTP ke nomor WhatsApp baru tanpa mengganti nomor lama.
     */
    public function requestWhatsappChange(WhatsappChangeRequest $request): RedirectResponse
    {
        $user = $request->user();

        abort_unless($user instanceof User, 403);

        /** @var string $number */
        $number = $request->validated('whatsapp_number');

        if (! $this->otpService->issue($user, $number)) {
            $reachedLimit = $this->otpService->sendsInLastHour($user) >= (int) config('otp.max_sends_per_hour');

            return back()->withErrors([
                'whatsapp_number' => $reachedLimit
                    ? trans('verification.resend_limit')
                    : trans('verification.resend_cooldown', [
                        'seconds' => $this->otpService->resendWaitSeconds($user),
                    ]),
            ]);
        }

        $request->session()->put('whatsapp.change', true);

        return to_route('verification.whatsapp.notice');
    }

    /**
     * Delete the user's profile.
     */
    public function destroy(ProfileDeleteRequest $request): RedirectResponse
    {
        $user = $request->user();

        Auth::logout();

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }
}
