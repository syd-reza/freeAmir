<x-login-layout>
    @include('auth.partials.header')

    <div id="auth-login-1" x-data="loginForm(@js(old('email', '')))" class="relative flex flex-1 flex-col items-center justify-center overflow-hidden px-4 py-10">
        <div id="auth-login-2" aria-hidden="true" class="adla-dots pointer-events-none absolute inset-0 opacity-60"></div>
        <div id="auth-login-3" aria-hidden="true" class="pointer-events-none absolute -top-32 right-1/2 h-80 w-80 translate-x-1/2 rounded-full bg-primary/10 blur-3xl"></div>

        <div id="auth-login-4" class="relative w-full max-w-md">
            <div id="auth-login-5" class="text-center">
                <span class="inline-flex h-14 w-14 items-center justify-center rounded-2xl bg-primary/10 text-primary">
                    <svg class="h-7 w-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 3v18M5 21h14M4 7h16M7 7l-3 6a5 5 0 0 0 6 0zM17 7l3 6a5 5 0 0 1-6 0zM12 3 4.5 7m7.5-4 7.5 4" />
                    </svg>
                </span>
                <h1 class="mt-4 text-3xl font-black tracking-tight text-primary">{{ __('Login') }}</h1>
                <p class="mt-1.5 text-sm text-base-content/60">{{ __(config('app.name')) }}</p>
            </div>

            <form method="POST" action="{{ route('login') }}" autocomplete="on"
                class="adla-shadow mt-8 rounded-2xl border border-base-200 bg-base-100 p-6 sm:p-8">
                @csrf
                <x-show-message-bags />

                <x-text-input class="mt-4 w-full max-w-none" :title="__('Email')" input_name="email" id_input="email"
                    type="email" :placeholder="__('Enter your email')" x-model="email" autocomplete="username" required autofocus />
                <x-text-input class="mt-4 w-full max-w-none" :title="__('Password')" input_name="password" id_input="password"
                    type="password" :placeholder="__('Enter your password')" autocomplete="current-password" required />
                <div id="auth-login-6" class="mt-3">
                    <input type="hidden" name="remember" value="0">
                    <x-checkbox name="remember" id="remember" value="1" :title="__('Remember Me')" :checked="old('remember', '0')" />
                </div>
                <div id="auth-login-7" class="mx-auto mt-4 flex w-full max-w-none flex-col gap-2 sm:flex-row sm:items-center">
                    <button type="submit" class="btn btn-sm w-full btn-primary rounded-xl px-4 sm:w-auto sm:shrink-0 md:btn-md">{{ __('Login') }}</button>
                    <a href="{{ route('password.request') }}" class="btn btn-sm w-full btn-ghost whitespace-nowrap sm:min-w-0 sm:flex-1 md:btn-md">{{ __('Forgot Password') }}</a>
                </div>
            </form>

                @if(config('app.registration'))
                    <div id="auth-login-8" class="mt-3">
                        <p class="text-center">{{ __('Don\'t have an account?') }} <a class="text-info" href="{{ route('register') }}">{{ __('Sign up') }}</a></p>
                    </div>
                @endif

                @if (!app()->isProduction())
                    <div id="auth-login-9" class="overflow-x-auto mt-3">
                        <p class="text-sm">{{ __('You can use one of the emails below to log in') }}.</p>
                        <table class="table w-full text-right">
                            <thead>
                                <tr>
                                    <th class="text-right">{{ __('Email') }}</th>
                                </tr>
                            </thead>

                            <tbody>
                                <template x-for="(user, index) in demoUsers" :key="index">
                                    <tr class="hover:bg-gray-100 cursor-pointer">
                                        <td class="text-left direction-ltr select-text p-2" x-text="user" @click="selectEmail(user)"></td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                    </div>
                    <p class="text-sm mt-1">{!! __('The default password for all users is :password', ['password' => '<strong>password</strong>']) !!}.</p>
                @endif
            </div>

        @include('auth.partials.footer')
    </div>
    <script>
        function loginForm(initialEmail = '') {
            return {
                email: initialEmail,
                demoUsers: [
                    'admin@example.com',
                    'accountant@example.com',
                    'seller@example.com'
                ],

                selectEmail(email) {
                    this.email = email;
                }
            }
        }
    </script>
</x-login-layout>
