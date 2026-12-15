<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
            Teléfono para verificación por SMS
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white dark:bg-gray-800 shadow-xl sm:rounded-lg p-6 space-y-6">

                @if (session('status'))
                    <p class="text-sm font-medium text-green-600">{{ session('status') }}</p>
                @endif

                <x-validation-errors />

                <div class="text-sm text-gray-700 dark:text-gray-300">
                    @if ($verified)
                        Teléfono verificado: <strong>*** {{ substr($phone, -4) }}</strong>
                    @else
                        No tienes un teléfono verificado.
                    @endif
                </div>

                <form method="POST" action="{{ route('phone.send') }}">
                    @csrf
                    <x-label for="phone" value="{{ $verified ? 'Cambiar teléfono' : 'Tu teléfono' }} (formato +52…)" />
                    <x-input id="phone" class="block mt-1 w-full" type="tel" name="phone"
                             value="{{ old('phone') }}" placeholder="+528711234567" required />
                    <x-button class="mt-3">Enviar código por SMS</x-button>
                </form>

                @if ($pending)
                    <form method="POST" action="{{ route('phone.verify') }}">
                        @csrf
                        <p class="text-sm text-gray-600 dark:text-gray-400 mb-2">
                            Escribe el código enviado a *** {{ substr($pending, -4) }}.
                        </p>
                        <x-input id="code" class="block w-full" type="text" name="code"
                                 inputmode="numeric" autocomplete="one-time-code" maxlength="6" required />
                        <x-button class="mt-3">Verificar teléfono</x-button>
                    </form>
                @endif

            </div>
        </div>
    </div>
</x-app-layout>