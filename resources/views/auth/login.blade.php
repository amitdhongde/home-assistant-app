@extends('layouts.auth')

@section('title', 'Sign In')

@section('content')
<main class="auth-shell auth-shell--login">
    <x-auth.showcase
        variant="login"
        eyebrow=""
        title=""
        highlight=""
        description="A flexible platform to monitor, control and automate a wide range of devices for your home, building or facility."
    />

    <section class="auth-panel-wrap auth-panel-wrap--login" aria-labelledby="auth-title">
        <div class="auth-panel auth-panel--login">
            <header class="auth-panel__heading auth-panel__heading--login">
                <h2 id="auth-title">Sign In</h2>
                <p>Access your Home Hub</p>
            </header>

            <div class="auth-social-stack" aria-label="Social sign-in options">
                <button class="auth-social-button" type="button" aria-disabled="true" data-preview-action>
                    <span class="auth-social-button__google" aria-hidden="true">G</span>
                    <span>Continue with Google</span>
                </button>
                <button class="auth-social-button" type="button" aria-disabled="true" data-preview-action>
                    <svg class="auth-social-button__apple" viewBox="0 0 24 24" aria-hidden="true">
                        <path fill="currentColor" d="M17.05 12.54c-.02-2.14 1.75-3.17 1.83-3.22-1-1.46-2.55-1.66-3.1-1.68-1.32-.14-2.59.78-3.26.78-.68 0-1.71-.76-2.82-.74-1.45.02-2.79.84-3.54 2.13-1.51 2.61-.39 6.46 1.08 8.57.71 1.03 1.55 2.19 2.65 2.15 1.06-.04 1.46-.69 2.74-.69 1.27 0 1.64.69 2.77.67 1.15-.02 1.87-1.05 2.58-2.08.81-1.19 1.14-2.35 1.16-2.41-.03-.01-2.22-.85-2.24-3.48ZM14.9 6.24c.57-.69.96-1.65.85-2.61-.82.03-1.82.55-2.41 1.23-.53.61-.99 1.59-.86 2.52.92.07 1.86-.47 2.42-1.14Z"/>
                    </svg>
                    <span>Continue with Apple</span>
                </button>
            </div>

            <div class="auth-divider auth-divider--login"><span>or</span></div>

            <form class="auth-form auth-form--login" method="POST" action="{{ route('login.action') }}">
                @csrf
                <div class="auth-field">
                    <label for="login-email">Email Address</label>
                    <div class="auth-input-wrap">
                        <svg class="auth-input-icon" viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2" fill="none" stroke="currentColor" stroke-width="2"/><path d="m4 7 8 6 8-6" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                        <input id="login-email" name="email" type="email" placeholder="Enter your email" autocomplete="email">
                    </div>
                </div>

                <div class="auth-field">
                    <label for="login-password">Password</label>
                    <div class="auth-input-wrap">
                        <svg class="auth-input-icon" viewBox="0 0 24 24" aria-hidden="true"><rect x="5" y="10" width="14" height="11" rx="2" fill="none" stroke="currentColor" stroke-width="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3" fill="none" stroke="currentColor" stroke-width="2"/><circle cx="12" cy="15" r="1.4" fill="currentColor"/><path d="M12 16v2" stroke="currentColor" stroke-width="1.8"/></svg>
                        <input id="login-password" name="password" type="password" placeholder="Enter your password" autocomplete="current-password">
                        <button class="auth-password-toggle" type="button" aria-label="Show password" data-password-toggle data-target="login-password">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2.5 12s3.4-6 9.5-6 9.5 6 9.5 6-3.4 6-9.5 6-9.5-6-9.5-6Z" fill="none" stroke="currentColor" stroke-width="2"/><circle cx="12" cy="12" r="3" fill="none" stroke="currentColor" stroke-width="2"/></svg>
                        </button>
                    </div>
                </div>

                <div class="auth-form-options">
                    <label class="auth-checkbox">
                        <input type="checkbox" name="remember">
                        <span>Remember me</span>
                    </label>
                    <a href="{{ route('auth.password.request') }}">Forgot password?</a>
                </div>

                <button class="auth-submit auth-submit--login"
                    type="submit">Sign In</button>
            </form>

            <footer class="auth-panel__footer auth-panel__footer--login">
                <span>Don't have an account?</span>
                <a href="#" aria-disabled="true" data-preview-link>Create Account</a>
            </footer>
        </div>
    </section>
</main>
@endsection
