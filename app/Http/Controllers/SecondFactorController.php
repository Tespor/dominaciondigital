<?php

namespace App\Http\Controllers;

use App\Services\SecondFactor;
use Illuminate\Http\Request;

class SecondFactorController extends Controller
{
    public function __construct(private SecondFactor $sf)
    {
    }

    public function choose(Request $request)
    {
        if ($request->session()->get('second_factor_ok')) {
            return redirect()->route('dashboard');
        }

        $user = $request->user();
        [$local, $domain] = explode('@', $user->email, 2);

        return view('auth.second-factor-choose', [
            'canSms' => ! empty($user->phone) && $user->phone_verified_at,
            'emailHint' => substr($local, 0, 2).str_repeat('*', max(strlen($local) - 2, 1)).'@'.$domain,
            'phoneHint' => $user->phone ? '*** '.substr($user->phone, -4) : null,
        ]);
    }

    public function send(Request $request)
    {
        $data = $request->validate(['channel' => ['required', 'in:email,sms']]);
        $user = $request->user();

        // El SMS solo va a un teléfono ya verificado (si no, quien robe la contraseña pondría el suyo).
        if ($data['channel'] === 'sms' && (empty($user->phone) || ! $user->phone_verified_at)) {
            return back()->withErrors(['channel' => 'No tienes un teléfono verificado.']);
        }

        if (($wait = $this->sf->secondsUntilResend($user)) > 0) {
            return back()->withErrors(['channel' => "Espera {$wait} segundos para pedir otro código."]);
        }

        try {
            $this->sf->send($user, $data['channel']);
        } catch (\Throwable $e) {
            report($e);

            return back()->withErrors(['channel' => 'No se pudo enviar el código. Intenta de nuevo.']);
        }

        $request->session()->put('second_factor_channel', $data['channel']);

        return redirect()->route('second-factor.verify');
    }

    public function verifyForm(Request $request)
    {
        $channel = $request->session()->get('second_factor_channel');

        if (! $channel) {
            return redirect()->route('second-factor.choose');
        }

        return view('auth.second-factor-verify', [
            'channel' => $channel,
            'wait' => $this->sf->secondsUntilResend($request->user()),
        ]);
    }

    public function verify(Request $request)
    {
        $request->validate(['code' => ['required', 'string', 'max:12']]);

        if ($this->sf->check($request->user(), $request->input('code'))) {
            $request->session()->regenerate();
            $request->session()->put('second_factor_ok', true);
            $request->session()->forget('second_factor_channel');

            return redirect()->route('dashboard');
        }

        return back()->withErrors(['code' => 'Código incorrecto o vencido.']);
    }
}