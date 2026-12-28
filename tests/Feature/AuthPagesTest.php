<?php

test('the login page matches the approved Home Hub sign-in content', function () {
    $response = $this->get(route('login'));

    $response
        ->assertOk()
        ->assertViewIs('auth.login')
        ->assertSee('Sign In')
        ->assertSee('Access your Home Hub')
        ->assertSee('A flexible platform to monitor, control and automate a wide range of devices for your home, building or facility.')
        ->assertSee('Continue with Google')
        ->assertSee('Continue with Apple')
        ->assertSee('>or<', false)
        ->assertSee('Email Address')
        ->assertSee('Password')
        ->assertSee('Remember me')
        ->assertSee('Forgot password?')
        ->assertSee("Don't have an account?")
        ->assertSee('Create Account');
});

test('the login preview does not submit credentials or advertise unimplemented authentication', function () {
    $response = $this->get(route('login'));

    $response
        ->assertOk()
        ->assertSee('data-preview-form', false)
        ->assertSee('data-preview-action', false)
        ->assertDontSee('Coming soon')
        ->assertDontSee('Contact your administrator')
        ->assertDontSee('Sign-in is a visual preview');
});

test('the forgot password page renders the recovery interface', function () {
    $response = $this->get(route('auth.password.request'));

    $response
        ->assertOk()
        ->assertViewIs('auth.forgot-password')
        ->assertSee('Forgot your password?')
        ->assertSee('recovery-email')
        ->assertSee('Send recovery link')
        ->assertSee('Return to Sign In');
});

test('the reset password page renders the new password fields', function () {
    $response = $this->get(route('auth.password.reset'));

    $response
        ->assertOk()
        ->assertViewIs('auth.reset-password')
        ->assertSee('Reset your password')
        ->assertSee('new-password')
        ->assertSee('confirm-password')
        ->assertSee('Reset Password')
        ->assertSee('UI preview');
});
