<x-guest-layout>
    <x-authentication-card>
        <x-slot name="logo">
            <x-authentication-card-logo />
        </x-slot>

        <h2 class="text-lg font-semibold text-gray-900 dark:text-gray-100 mb-1">Escribe tu código</h2>
        <p class="text-sm text-gray-600 dark:text-gray-400 mb-4">
            Te enviamos un código de 6 dígitos por {{ $channel === 'sms' ? 'SMS' : 'correo' }}. Vence en 10 minutos.
        </p>

        <x-validation-errors class="mb-4" />

        <form method="POST" action="{{ route('second-factor.check') }}">
            @csrf
            <x-label for="code" value="Código" />
            <x-input id="code" class="block mt-1 w-full" type="text" name="code"
                     inputmode="numeric" autocomplete="one-time-code" maxlength="6" required autofocus />

            <x-button class="mt-4 w-full justify-center">Verificar</x-button>
        </form>

        <form method="POST" action="{{ route('second-factor.send') }}" class="mt-4 text-center">
            @csrf
            <input type="hidden" name="channel" value="{{ $channel }}">
            <button type="submit" class="underline text-sm text-gray-600 dark:text-gray-400 hover:text-gray-900">
                Reenviar código @if ($wait > 0) (disponible en {{ $wait }} s) @endif
            </button>
        </form>

        <p class="mt-3 text-center">
            <a href="{{ route('second-factor.choose') }}" class="underline text-sm text-gray-600 dark:text-gray-400">
                Elegir otro método
            </a>
        </p>
    </x-authentication-card>
</x-guest-layout>