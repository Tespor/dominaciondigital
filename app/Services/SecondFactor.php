<?php

namespace App\Services;

use App\Models\LoginCode;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Twilio\Rest\Client;

class SecondFactor
{
    public const TTL_MINUTES = 10;
    public const MAX_ATTEMPTS = 5;
    public const RESEND_SECONDS = 60;

    /** Segundos que faltan para poder pedir otro código (0 = ya se puede). */
    public function secondsUntilResend(User $user): int
    {
        $last = LoginCode::where('user_id', $user->id)->useWritePdo()->latest('id')->first();

        if (! $last) {
            return 0;
        }

        return max(0, self::RESEND_SECONDS - (now()->timestamp - $last->created_at->timestamp));
    }

    /** Genera y envía un código por 'email' o 'sms'. */
    public function send(User $user, string $channel): void
    {
        if (! in_array($channel, ['email', 'sms'], true)) {
            throw new \InvalidArgumentException('Canal no válido.');
        }

        if ($channel === 'sms' && empty($user->phone)) {
            throw new \RuntimeException('El usuario no tiene teléfono registrado.');
        }

        // Los códigos anteriores sin usar quedan invalidados (no se borran).
        LoginCode::where('user_id', $user->id)
            ->whereNull('consumed_at')
            ->update(['consumed_at' => now()]);

        if ($channel === 'email') {
            $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
            $hash = Hash::make($code);

            LoginCode::create([
                'user_id' => $user->id,
                'channel' => 'email',
                'code_hash' => $hash,
                'expires_at' => now()->addMinutes(self::TTL_MINUTES),
            ]);

            Mail::raw(
                "Tu código de verificación es: {$code}\n\n"
                .'Vence en '.self::TTL_MINUTES." minutos. Si no fuiste tú, ignora este correo y cambia tu contraseña.",
                fn ($m) => $m->to($user->email)->subject('Tu código de verificación')
            );

            return;
        }

        // SMS: Twilio Verify genera, envía y valida el código.
        $this->twilio()->verify->v2
            ->services(config('services.twilio.verify_sid'))
            ->verifications
            ->create($user->phone, 'sms');

        LoginCode::create([
            'user_id' => $user->id,
            'channel' => 'sms',
            'code_hash' => 'twilio-verify',
            'expires_at' => now()->addMinutes(self::TTL_MINUTES),
        ]);
    }

    /** Valida el código escrito por el usuario. */
    public function check(User $user, string $input): bool
    {
        $input = preg_replace('/\D/', '', $input);

        if (strlen($input) !== 6) {
            return false;
        }

        $row = LoginCode::where('user_id', $user->id)
            ->whereNull('consumed_at')
            ->where('expires_at', '>', now())
            ->useWritePdo()
            ->latest('id')
            ->first();

        if (! $row || $row->attempts >= self::MAX_ATTEMPTS) {
            return false;
        }

        $row->increment('attempts');

        $ok = false;

        if ($row->channel === 'email') {
            $ok = Hash::check($input, $row->code_hash);
        } else {
            try {
                $res = $this->twilio()->verify->v2
                    ->services(config('services.twilio.verify_sid'))
                    ->verificationChecks
                    ->create(['to' => $user->phone, 'code' => $input]);
                $ok = $res->status === 'approved';
            } catch (\Throwable $e) {
                $ok = false;
            }
        }

        if ($ok || $row->attempts >= self::MAX_ATTEMPTS) {
            $row->update(['consumed_at' => now()]);
        }

        return $ok;
    }

        /** Envía un SMS de confirmación a un teléfono aún no guardado. */
    public function sendPhoneCode(string $phone): void
    {
        $this->twilio()->verify->v2
            ->services(config('services.twilio.verify_sid'))
            ->verifications
            ->create($phone, 'sms');
    }

    /** Comprueba el código recibido en ese teléfono. */
    public function checkPhoneCode(string $phone, string $code): bool
    {
        $code = preg_replace('/\D/', '', $code);

        if (strlen($code) !== 6) {
            return false;
        }

        try {
            $res = $this->twilio()->verify->v2
                ->services(config('services.twilio.verify_sid'))
                ->verificationChecks
                ->create(['to' => $phone, 'code' => $code]);

            return $res->status === 'approved';
        } catch (\Throwable $e) {
            return false;
        }
    }

    private function twilio(): Client
    {
        return new Client(config('services.twilio.sid'), config('services.twilio.token'));
    }
}