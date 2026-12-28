@extends('layouts.auth')

@section('title', 'Sign In')

@section('content')
<main class="auth-shell">
    <x-auth.showcase />

    <section class="auth-panel-wrap" aria-labelledby="auth-title">
        <div class="auth-panel">
            <header class="auth-panel__heading">
                <span class="auth-panel__eyebrow">Welcome back</span>
                <h2 id="auth-title">Sign In</h2>
                <p>Access your Home Hub</p>
            </header>

            <div class="auth-social-stack" aria-label="Social sign-in options">
                <button class="auth-social-button" type="button" disabled aria-disabled="true">
                    <span class="auth-social-button__google" aria-hidden="true">G</span>
                    <span>Continue with Google</span>
                    <small>Coming soon</small>
                </button>
                <button class="auth-social-button" type="button" disabled aria-disabled="true">
                    <svg class="auth-social-button__apple" viewBox="0 0 24 24" aria-hidden="true">
                        <path fill="currentColor" d="M17.05 12.54c-.02-2.14 1.75-3.17 1.83-3.22-1-1.46-2.55-1.66-3.1-1.68-1.32-.14-2.59.78-3.26.78-.68 0-1.71-.76-2.82-.74-1.45.02-2.79.84-3.54 2.13-1.51 2.61-.39 6.46 1.08 8.57.71 1.03 1.55 2.19 2.65 2.15 1.06-.04 1.46-.69 2.74-.69 1.27 0 1.64.69 2.77.67 1.15-.02 1.87-1.05 2.58-2.08.81-1.19 1.14-2.35 1.16-2.41-.03-.01-2.22-.85-2.24-3.48ZM14.9 6.24c.57-.69.96-1.65.85-2.61-.82.03-1.82.55-2.41 1.23-.53.61-.99 1.59-.86 2.52.92.07 1.86-.47 2.42-1.14Z"/>
                    </svg>
                    <span>Continue with Apple</span>
                    <small>Coming soon</small>
                </button>
            </div>

            <div class="auth-divider"><span>or continue with email</span></div>

            <form class="auth-form" data-preview-form>
                <div class="auth-field">
                    <label for="login-email">Email address</label>
                    <div class="auth-input-wrap">
                        <span class="auth-input-icon" aria-hidden="true">✉</span>
                        <input id="login-email" name="email" type="email" placeholder="Enter your email" autocomplete="email">
                    </div>
                </div>

                <div class="auth-field">
                    <label for="login-password">Password</label>
                    <div class="auth-input-wrap">
                        <span class="auth-input-icon" aria-hidden="true">▣</span>
                        <input id="login-password" name="password" type="password" placeholder="Enter your password" autocomplete="current-password">
                        <button class="auth-password-toggle" type="button" aria-label="Show password" data-password-toggle data-target="login-password">Show</button>
                    </div>
                </div>

                <div class="auth-form-options">
                    <label class="auth-checkbox">
                        <input type="checkbox" name="remember">
                        <span>Remember me</span>
                    </label>
                    <a href="{{ route('auth.password.request') }}">Forgot password?</a>
                </div>

                <button class="auth-submit" type="submit" disabled aria-disabled="true">Sign In <span>→</span></button>
            </form>

            <p class="auth-preview-note" role="note">
                Sign-in is a visual preview. Google, Apple and email authentication are not connected yet.
            </p>

            <footer class="auth-panel__footer">
                <span>Need an account?</span>
                <span class="auth-static-link">Contact your administrator</span>
            </footer>
        </div>

        <p class="auth-copyright">Home Assistant Home Hub <span>·</span> Secure access preview</p>
    </section>
</main>
@endsection
