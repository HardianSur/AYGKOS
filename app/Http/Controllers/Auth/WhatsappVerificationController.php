<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Otp\OtpResult;
use App\Services\Otp\OtpService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class WhatsappVerificationController extends Controller
{
    public function __construct(private readonly OtpService $otpService) {}

    /**
     * Tampilkan halaman verifikasi WhatsApp.
     */
    public function show(Request $request): Response|RedirectResponse
    {
        $user = $this->currentUser($request);
        $pendingNumber = $this->otpService->pendingNumber($user);

        if ($pendingNumber === null && $user->whatsapp_verified_at !== null) {
            return redirect()->route('dashboard');
        }

        return Inertia::render('auth/verify-whatsapp', [
            'status' => $request->session()->get('status'),
            'whatsappNumber' => $this->maskNumber($pendingNumber ?? $user->whatsapp_number),
            'changingNumber' => $pendingNumber !== null && $user->whatsapp_verified_at !== null,
            'canResend' => $this->otpService->canResend($user),
            'resendIn' => $this->otpService->resendWaitSeconds($user),
        ]);
    }

    /**
     * Periksa kode yang dikirim pengguna.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'digits:6'],
        ]);

        $result = $this->otpService->verify(
            $this->currentUser($request),
            $validated['code'],
        );

        if ($result === OtpResult::Verified) {
            if ($request->session()->pull('whatsapp.change', false) === true) {
                Inertia::flash('toast', [
                    'type' => 'success',
                    'message' => trans('verification.number_changed'),
                ]);

                return to_route('profile.edit');
            }

            return redirect()->route('dashboard')->with('status', trans('verification.verified'));
        }

        if ($result === OtpResult::AlreadyVerified) {
            return redirect()->route('dashboard')->with('status', trans('verification.verified'));
        }

        return back()->withErrors([
            'code' => trans(match ($result) {
                OtpResult::Expired => 'verification.expired_code',
                OtpResult::TooManyAttempts => 'verification.too_many_attempts',
                OtpResult::NumberTaken => 'verification.number_taken',
                default => 'verification.invalid_code',
            }),
        ]);
    }

    /**
     * Terbitkan dan kirim kode baru.
     */
    public function resend(Request $request): RedirectResponse
    {
        $user = $this->currentUser($request);
        $target = $this->otpService->pendingNumber($user);

        if ($target === null) {
            return back()->withErrors(['resend' => trans('verification.missing_pending_number')]);
        }

        if (! $this->otpService->canResend($user)) {
            $reachedLimit = $this->otpService->sendsInLastHour($user) >= (int) config('otp.max_sends_per_hour');

            return back()->withErrors([
                'resend' => $reachedLimit
                    ? trans('verification.resend_limit')
                    : trans('verification.resend_cooldown', [
                        'seconds' => $this->otpService->resendWaitSeconds($user),
                    ]),
            ]);
        }

        $this->otpService->issue($user, $target);

        return back()->with('status', trans('verification.code_sent'));
    }

    private function currentUser(Request $request): User
    {
        $user = $request->user();

        abort_unless($user instanceof User, 401);

        return $user;
    }

    /**
     * Samarkan nomor agar halaman tidak membocorkan nomor penuh.
     */
    private function maskNumber(?string $number): ?string
    {
        if ($number === null || strlen($number) < 6) {
            return $number;
        }

        return substr($number, 0, 4).'****'.substr($number, -3);
    }
}
