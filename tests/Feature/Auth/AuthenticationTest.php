<?php

use App\Models\User;

test('login screen can be rendered', function () {
    $response = $this->get(route('login'));

    $response
        ->assertOk()
        ->assertSee('lang="ar" dir="rtl"', escape: false)
        ->assertSee('TeamLens')
        ->assertSee('أهلًا بعودتك')
        ->assertSee('البريد الإلكتروني')
        ->assertSee('تسجيل الدخول');
});

test('users can authenticate using the login screen', function () {
    $user = User::factory()->create();

    $response = $this->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'password',
    ]);

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('dashboard', absolute: false));

    $this->assertAuthenticated();
});

test('users can not authenticate with invalid password', function () {
    $user = User::factory()->create();

    $response = $this->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'wrong-password',
    ]);

    $response->assertSessionHasErrors([
        'email' => 'بيانات تسجيل الدخول غير صحيحة. تحقق من البريد الإلكتروني وكلمة المرور.',
    ]);

    $this->assertGuest();
});

test('login screen shows Arabic messages when required credentials are missing', function () {
    $response = $this->post(route('login.store'), []);

    $response->assertSessionHasErrors([
        'email' => 'حقل البريد الإلكتروني مطلوب.',
        'password' => 'حقل كلمة المرور مطلوب.',
    ]);
});

test('users can logout', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->post(route('logout'));

    $response->assertRedirect(route('home'));

    $this->assertGuest();
});
