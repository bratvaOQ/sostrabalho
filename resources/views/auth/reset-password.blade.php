<x-guest-layout>
    <div class="mb-6 text-center">
        <div class="mx-auto mb-3 flex h-14 w-14 items-center justify-center rounded-2xl bg-blue-50 text-blue-700">
            <svg class="h-7 w-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V7a4.5 4.5 0 0 0-9 0v3.5m-1.25 0h11.5A1.75 1.75 0 0 1 19.5 12.25v7A1.75 1.75 0 0 1 17.75 21h-11.5A1.75 1.75 0 0 1 4.5 19.25v-7a1.75 1.75 0 0 1 1.75-1.75Z" />
            </svg>
        </div>
        <h1 class="text-xl font-bold text-slate-900">Crie uma nova senha</h1>
        <p class="mt-2 text-sm leading-6 text-slate-600">Escolha uma senha segura para voltar à sua conta SOS Trabalho.</p>
    </div>

    <form method="POST" action="{{ route('password.store') }}" class="space-y-4">
        @csrf
        <input type="hidden" name="token" value="{{ $request->route('token') }}">

        <div>
            <x-input-label for="email" value="E-mail da conta" />
            <x-text-input id="email" class="mt-1 block w-full" type="email" name="email" :value="old('email', $request->email)" required autofocus autocomplete="username" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="password" value="Nova senha" />
            <x-text-input id="password" class="mt-1 block w-full" type="password" name="password" required minlength="8" autocomplete="new-password" />
            <p class="mt-1 text-xs text-slate-500">Use pelo menos 8 caracteres.</p>
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="password_confirmation" value="Confirme a nova senha" />
            <x-text-input id="password_confirmation" class="mt-1 block w-full" type="password" name="password_confirmation" required minlength="8" autocomplete="new-password" />
            <x-input-error :messages="$errors->get('password_confirmation')" class="mt-2" />
        </div>

        <x-primary-button class="w-full justify-center">Salvar nova senha</x-primary-button>
        <div class="text-center">
            <a class="text-sm font-medium text-blue-700 hover:text-blue-900" href="{{ route('login') }}">Voltar ao login</a>
        </div>
    </form>
</x-guest-layout>
