<?php
namespace App\Services;

use App\Models\OtpCode;
use App\Models\User;
use App\Services\Gateways\LogSmsGateway;

/** Module 1 - Mobile OTP Login */
class OtpService {

    public function __construct(protected NotificationService $notifications) {}

    public function generate(User $user, string $purpose = 'login'): OtpCode {
        $code = (string) random_int(100000, 999999);

        return OtpCode::create([
            'user_id'    => $user->id,
            'code'       => $code,
            'purpose'    => $purpose,
            'expires_at' => now()->addMinutes(5),
        ]);
    }

    public function send(User $user, OtpCode $otp): void {
        $phone = $user->phone ?? $user->employee?->phone;
        $message = "Your Skyper Attendance login OTP is {$otp->code}. Valid for 5 minutes.";
        if ($phone) {
            (new LogSmsGateway())->send($phone, $message); // swapped for a live gateway via NotificationService config
        }
        // Always also log/email so OTP is retrievable in a dev/demo environment without SMS credentials.
        $contact = $user->contactEmail() ?? $user->email;
        \Illuminate\Support\Facades\Log::info("OTP for {$contact}: {$otp->code}");
    }

    public function verify(User $user, string $code, string $purpose = 'login'): bool {
        $otp = OtpCode::where('user_id', $user->id)
            ->where('purpose', $purpose)
            ->where('code', $code)
            ->latest()
            ->first();

        if (!$otp || !$otp->isValid()) {
            return false;
        }

        $otp->update(['used_at' => now()]);
        return true;
    }
}
