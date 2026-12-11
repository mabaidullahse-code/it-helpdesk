<?php

namespace App\Services;

use App\Jobs\SendOtpEmailJob;
use App\Models\EmailOtp;
use Illuminate\Support\Facades\Log;

class OtpService
{
    /**
     * Generate a 4-digit OTP expiring in 30 minutes.
     */
    public function generate(string $email, string $purpose, ?array $payload = null): EmailOtp
    {
        $normalizedEmail = strtolower(trim($email));

        // Invalidate old active OTPs for this email and purpose
        EmailOtp::where('email', $normalizedEmail)
            ->where('purpose', $purpose)
            ->where('is_used', false)
            ->delete();

        // 4 digits only (1000 - 9999)
        $code = (string) random_int(1000, 9999);

        $otp = EmailOtp::create([
            'email' => $normalizedEmail,
            'otp' => $code,
            'purpose' => $purpose,
            'payload' => $payload,
            'expires_at' => now()->addMinutes(30),
            'is_used' => false,
        ]);

        // Always log OTP for development / backup tracking
        Log::info("UHS IT Portal OTP generated for {$normalizedEmail} [{$purpose}]: {$code} (expires in 30 mins)");

        // Send via email
        $this->sendOtpMail($normalizedEmail, $code, $purpose, $payload['name'] ?? null);

        return $otp;
    }

    /**
     * Verify a 4-digit OTP.
     */
    public function verify(string $email, string $purpose, string $otp): ?EmailOtp
    {
        $normalizedEmail = strtolower(trim($email));
        $trimmedOtp = trim($otp);

        $record = EmailOtp::where('email', $normalizedEmail)
            ->where('purpose', $purpose)
            ->where('otp', $trimmedOtp)
            ->where('is_used', false)
            ->where('expires_at', '>=', now())
            ->first();

        if ($record) {
            $record->update(['is_used' => true]);

            return $record;
        }

        return null;
    }

    /**
     * Send email with the 4-digit OTP.
     */
    public function sendOtpMail(string $email, string $otp, string $purpose, ?string $recipientName = null): void
    {
        // Dispatch to background queue workers for instant UI responsiveness
        SendOtpEmailJob::dispatch($email, $otp, $purpose, $recipientName);
    }
}
