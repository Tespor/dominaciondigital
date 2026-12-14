<x-guest-layout>
    <x-authentication-card>
        <x-slot name="logo">
            <x-authentication-card-logo />
        </x-slot>

        <h2 class="text-lg font-semibold text-gray-900 dark:text-gray-100 mb-1">Verifica tu identidad</h2>
        <p class="text-sm text-gray-600 dark:text-gray-400 mb-4">Elige cómo quieres recibir tu código de acceso.</p>

        <x-validation-errors class="mb-4" />

        <form method="POST" action="{{ route('second-factor.send') }}" class="space-y-3">
            @csrf

            <x-button type="submit" name="channel" value="email" class="w-full justify-center">
                Enviar por correo ({{ $emailHint }})
            </x-button>

            @if ($canSms)
                <x-button type="submit" name="channel" value="sms" class="w-full justify-center">
                    Enviar por SMS ({{ $phoneHint }})
                </x-button>
            @else
                <p class="text-xs text-gray-500 dark:text-gray-400">
                    El SMS no está disponible: aún no tienes un teléfono verificado en tu perfil.
                </p>
            @endif
        </form>

        <form method="POST" action="{{ route('logout') }}" class="mt-4 text-center">
            @csrf
            <button type="submit" class="underline text-sm text-gray-600 dark:text-gray-400 hover:text-gray-900">
                Cancelar y cerrar sesión
            </button>
        </form>
    </x-authentication-card>
</x-guest-layout>