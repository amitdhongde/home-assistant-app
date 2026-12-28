<?php

test('the login page renders the email and social sign-in options', function () {
    $response = $this->get(route('login'));

    $response
        ->assertOk()
        ->assertViewIs('auth.login')
        ->assertSee('Sign In')
        ->assertSee('Continue with Google')
        ->assertSee('Continue with Apple')
        ->assertSee('Forgot password?')
        ->assertSee('Sign-in is a visual preview');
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
