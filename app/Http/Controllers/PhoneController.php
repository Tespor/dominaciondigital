<?php

namespace App\Http\Controllers;

use App\Services\SecondFactor;
use Illuminate\Http\Request;

class PhoneController extends Controller
{
    public function __construct(private SecondFactor $sf)
    {
    }

    public function show(Request $request)
    {
        $user = $request->user();

        return view('profile.phone', [
            'phone' => $user->phone,
            'verified' => (bool) $user->phone_verified_at,
            'pending' => $request->session()->get('phone_pending'),
        ]);
    }

    public function send(Request $request)
    {
        $data = $request->validate(
            ['phone' => ['required', 'regex:/^\+[1-9]\d{7,14}$/']],
            ['phone.regex' => 'Usa el formato internacional, por ejemplo +528711234567.']
        );

        try {
            $this->sf->sendPhoneCode($data['phone']);
        } catch (\Throwable $e) {
            report($e);

            return back()->withErrors(['phone' => 'No se pudo enviar el SMS. Revisa el número.'])->withInput();
        }

        $request->session()->put('phone_pending', $data['phone']);

        return redirect()->route('phone.show')->with('status', 'Te enviamos un código por SMS.');
    }

    public function verify(Request $request)
    {
        $request->validate(['code' => ['required', 'string', 'max:12']]);

        $phone = $request->session()->get('phone_pending');

        if (! $phone) {
            return redirect()->route('phone.show');
        }

        if ($this->sf->checkPhoneCode($phone, $request->input('code'))) {
            $request->user()->forceFill([
                'phone' => $phone,
                'phone_verified_at' => now(),
            ])->save();

            $request->session()->forget('phone_pending');

            return redirect()->route('phone.show')->with('status', 'Teléfono verificado. Ya puedes usar el SMS al iniciar sesión.');
        }

        return back()->withErrors(['code' => 'Código incorrecto o vencido.']);
    }
}