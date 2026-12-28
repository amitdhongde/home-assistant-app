@extends('layouts.auth')

@section('title', 'Forgot Password')

@section('content')
<main class="auth-shell">
    <x-auth.showcase
        eyebrow="Account recovery"
        title="Back to"
        highlight="what matters."
        description="A simple, secure way to get back into your connected home and facility workspace."
    />

    <section class="auth-panel-wrap" aria-labelledby="auth-title">
        <div class="auth-panel auth-panel--compact">
            <a class="auth-back-link" href="{{ route('login') }}"><span aria-hidden="true">←</span> Back to sign in</a>

            <div class="auth-symbol auth-symbol--mail" aria-hidden="true">
                <svg viewBox="0 0 48 48"><path d="M8 13h32v23H8z" fill="none" stroke="currentColor" stroke-width="2.8" stroke-linejoin="round"/><path d="m9 15 15 12 15-12" fill="none" stroke="currentColor" stroke-width="2.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
            </div>

            <header class="auth-panel__heading auth-panel__heading--left">
                <span class="auth-panel__eyebrow">Account recovery</span>
                <h2 id="auth-title">Forgot your password?</h2>
                <p>Enter the email address associated with your Home Hub account. We'll use it to help you get back in.</p>
            </header>

            <form class="auth-form" data-preview-form>
                <div class="auth-field">
                    <label for="recovery-email">Email address</label>
                    <div class="auth-input-wrap">
                        <span class="auth-input-icon" aria-hidden="true">✉</span>
                        <input id="recovery-email" name="email" type="email" placeholder="Enter your email" autocomplete="email">
                    </div>
                </div>

                <button class="auth-submit" type="submit" disabled aria-disabled="true">Send recovery link <span>→</span></button>
            </form>

            <p class="auth-preview-note" role="note">
                Password recovery is a UI preview. Email delivery and reset-token handling have not been implemented.
            </p>

            <div class="auth-panel__footer auth-panel__footer--stacked">
                <span>Remembered your password?</span>
                <a href="{{ route('login') }}">Return to Sign In</a>
            </div>

            <div class="auth-preview-shortcut">
                Design review: <a href="{{ route('auth.password.reset') }}">View the reset password screen</a>
            </div>
        </div>

        <p class="auth-copyright">Home Assistant Home Hub <span>·</span> Secure access preview</p>
    </section>
</main>
@endsection
