<x-section-border />

<div class="mt-10 sm:mt-0">
    <x-action-section>
        <x-slot name="title">Teléfono para SMS</x-slot>

        <x-slot name="description">
            Registra y verifica tu celular para poder recibir códigos de acceso por SMS al iniciar sesión.
        </x-slot>

        <x-slot name="content">
            @if (session('phone_status'))
                <p class="mb-4 text-sm font-medium text-green-600">{{ session('phone_status') }}</p>
            @endif

            @if ($errors->phone->any())
                <ul class="mb-4 text-sm text-red-600 list-disc list-inside">
                    @foreach ($errors->phone->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            @endif

            <div class="text-sm text-gray-700">
                @if (auth()->user()->phone_verified_at)
                    Teléfono verificado: <strong>*** {{ substr(auth()->user()->phone, -4) }}</strong>
                @else
                    No tienes un teléfono verificado.
                @endif
            </div>

            <form method="POST" action="{{ route('phone.send') }}" class="mt-4 space-y-3">
                @csrf
                <div>
                    <x-label for="phone" value="{{ auth()->user()->phone_verified_at ? 'Cambiar teléfono' : 'Teléfono' }} (formato +52…)" />
                    <x-input id="phone" class="block mt-1 w-full" type="tel" name="phone"
                             value="{{ old('phone') }}" placeholder="+528711234567" required />
                </div>
                <div>
                    <x-label for="phone_password" value="Contraseña actual" />
                    <x-input id="phone_password" class="block mt-1 w-full" type="password" name="password"
                             autocomplete="current-password" required />
                </div>
                <x-button>Enviar código por SMS</x-button>
            </form>

            @if (session('phone_pending'))
                <form method="POST" action="{{ route('phone.verify') }}" class="mt-6">
                    @csrf
                    <p class="text-sm text-gray-600 mb-2">
                        Escribe el código enviado a *** {{ substr(session('phone_pending'), -4) }}.
                    </p>
                    <x-input id="phone_code" class="block w-full" type="text" name="code"
                             inputmode="numeric" autocomplete="one-time-code" maxlength="6" required />
                    <x-button class="mt-3">Verificar teléfono</x-button>
                </form>
            @endif
        </x-slot>
    </x-action-section>
</div>