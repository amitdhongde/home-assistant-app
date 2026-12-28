@extends('layouts.auth')

@section('title', 'Reset Password')

@section('content')
<main class="auth-shell">
    <x-auth.showcase
        eyebrow=""
        title="A fresh start,"
        highlight="securely connected."
        description="Choose a strong password to keep access to your home, devices and connected services protected."
    />

    <section class="auth-panel-wrap" aria-labelledby="auth-title">
        <div class="auth-panel auth-panel--compact">
            <a class="auth-back-link" href="{{ route('auth.password.request') }}"><span aria-hidden="true">←</span> Back to password recovery</a>

            <div class="auth-symbol auth-symbol--lock" aria-hidden="true">
                <svg viewBox="0 0 48 48"><rect x="10" y="21" width="28" height="21" rx="4" fill="none" stroke="currentColor" stroke-width="2.8"/><path d="M16 21v-7a8 8 0 0 1 16 0v7" fill="none" stroke="currentColor" stroke-width="2.8" stroke-linecap="round"/><circle cx="24" cy="31" r="2.5" fill="currentColor"/><path d="M24 34v3" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"/></svg>
            </div>

            <header class="auth-panel__heading auth-panel__heading--left">
                <span class="auth-panel__eyebrow">Set a new password</span>
                <h2 id="auth-title">Reset your password</h2>
                <p>Choose a new password for your Home Hub account. Use a strong password you don't use elsewhere.</p>
            </header>

            <form class="auth-form" method="POST" action="{{ route('auth.password.reset.action') }}">
                @csrf
                <div class="auth-field">
                    <label for="reset-email">Email address</label>
                    <div class="auth-input-wrap">
                        <span class="auth-input-icon" aria-hidden="true">✉</span>
                        <input id="reset-email" name="email" type="email" placeholder="Enter your email" autocomplete="email">
                    </div>
                </div>

                <div class="auth-field">
                    <label for="new-password">New password</label>
                    <div class="auth-input-wrap">
                        <span class="auth-input-icon" aria-hidden="true">▣</span>
                        <input id="new-password" name="password" type="password" placeholder="Create a new password" autocomplete="new-password">
                        <button class="auth-password-toggle" type="button" aria-label="Show password" data-password-toggle data-target="new-password">Show</button>
                    </div>
                </div>

                <div class="auth-field">
                    <label for="confirm-password">Confirm new password</label>
                    <div class="auth-input-wrap">
                        <span class="auth-input-icon" aria-hidden="true">▣</span>
                        <input id="confirm-password" name="password_confirmation" type="password" placeholder="Enter your password again" autocomplete="new-password">
                        <button class="auth-password-toggle" type="button" aria-label="Show password" data-password-toggle data-target="confirm-password">Show</button>
                    </div>
                </div>

                <div class="auth-password-hint">
                    <span aria-hidden="true">ⓘ</span>
                    Use at least 12 characters with a mix of letters, numbers and symbols.
                </div>

                <button class="auth-submit"
                    type="submit">Reset Password <span>→</span></button>
            </form>

            <p class="auth-preview-note" role="note">
                This reset screen is a UI preview. A valid reset token and password update service are not connected.
            </p>

            <div class="auth-panel__footer auth-panel__footer--stacked">
                <a href="{{ route('login') }}">Return to Sign In</a>
            </div>
        </div>

        <p class="auth-copyright">Home Assistant Home Hub <span>·</span> Secure access preview</p>
    </section>
</main>
@endsection
