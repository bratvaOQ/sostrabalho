<x-guest-layout>
    <div class="mb-6 text-center">
        <div class="mx-auto mb-3 flex h-14 w-14 items-center justify-center rounded-2xl bg-blue-50 text-blue-700">
            <svg class="h-7 w-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V7a4.5 4.5 0 0 0-9 0v3.5m-1.25 0h11.5A1.75 1.75 0 0 1 19.5 12.25v7A1.75 1.75 0 0 1 17.75 21h-11.5A1.75 1.75 0 0 1 4.5 19.25v-7a1.75 1.75 0 0 1 1.75-1.75Z" />
            </svg>
        </div>
        <h1 class="text-xl font-bold text-slate-900">Recupere sua senha</h1>
        <p class="mt-2 text-sm leading-6 text-slate-600">Informe o e-mail da sua conta e enviaremos um link seguro para redefini-la.</p>
    </div>

    <x-auth-session-status class="mb-4" :status="session('status')" />

    <form method="POST" action="{{ route('password.email') }}" class="space-y-4">
        @csrf
        <div>
            <x-input-label for="email" value="E-mail da conta" />
            <x-text-input id="email" class="mt-1 block w-full" type="email" name="email" :value="old('email')" required autofocus autocomplete="username" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <x-primary-button class="w-full justify-center">Enviar link de recuperação</x-primary-button>
        <div class="text-center">
            <a class="text-sm font-medium text-blue-700 hover:text-blue-900" href="{{ route('login') }}">Voltar ao login</a>
        </div>
    </form>
</x-guest-layout>
