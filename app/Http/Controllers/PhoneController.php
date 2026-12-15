<?php

namespace App\Http\Controllers;

use App\Services\SecondFactor;
use Illuminate\Http\Request;

class PhoneController extends Controller
{
    public function __construct(private SecondFactor $sf)
    {
    }

    public function send(Request $request)
    {
        $data = $request->validateWithBag('phone', [
            'phone' => ['required', 'regex:/^\+[1-9]\d{7,14}$/'],
            'password' => ['required', 'current_password'],
        ], [
            'phone.regex' => 'Usa el formato internacional, por ejemplo +528711234567.',
            'password.current_password' => 'La contraseña no es correcta.',
        ]);

        try {
            $this->sf->sendPhoneCode($data['phone']);
        } catch (\Throwable $e) {
            report($e);

            return redirect()->route('profile.show')
                ->withErrors(['phone' => 'No se pudo enviar el SMS. Revisa el número.'], 'phone')
                ->withInput(['phone' => $data['phone']]);
        }

        $request->session()->put('phone_pending', $data['phone']);

        return redirect()->route('profile.show')->with('phone_status', 'Te enviamos un código por SMS.');
    }

    public function verify(Request $request)
    {
        $request->validateWithBag('phone', ['code' => ['required', 'string', 'max:12']]);

        $phone = $request->session()->get('phone_pending');

        if (! $phone) {
            return redirect()->route('profile.show');
        }

        if ($this->sf->checkPhoneCode($phone, $request->input('code'))) {
            $request->user()->forceFill([
                'phone' => $phone,
                'phone_verified_at' => now(),
            ])->save();

            $request->session()->forget('phone_pending');

            return redirect()->route('profile.show')
                ->with('phone_status', 'Teléfono verificado. Ya puedes usar el SMS al iniciar sesión.');
        }

        return redirect()->route('profile.show')
            ->withErrors(['code' => 'Código incorrecto o vencido.'], 'phone');
    }
}