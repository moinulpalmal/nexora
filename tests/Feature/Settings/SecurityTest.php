<?php

use App\Models\User;
use Illuminate\Support\Facades\Hash;

test('security page requires a recent password confirmation', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('security.edit'))
        ->assertRedirect(route('password.confirm'));
});

test('security page is displayed once the password is confirmed', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->withSession(['auth.password_confirmed_at' => time()])
        ->get(route('security.edit'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('settings/security'));
});

test('password can be updated', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->from(route('security.edit'))
        ->put(route('user-password.update'), [
            'current_password' => 'password',
            'password' => compliantPassword(),
            'password_confirmation' => compliantPassword(),
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('security.edit'));

    expect(Hash::check(compliantPassword(), $user->refresh()->password))->toBeTrue();
});

test('correct password must be provided to update password', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->from(route('security.edit'))
        ->put(route('user-password.update'), [
            'current_password' => 'wrong-password',
            'password' => compliantPassword(),
            'password_confirmation' => compliantPassword(),
        ])
        ->assertSessionHasErrors('current_password')
        ->assertRedirect(route('security.edit'));
});

test('the new password must differ from the current one, so a temporary password cannot be kept', function () {
    $user = User::factory()->create();
    $user->forceFill(['password' => compliantPassword(), 'must_change_password' => true])->saveQuietly();

    $this->actingAs($user)
        ->put(route('user-password.update'), [
            'current_password' => compliantPassword(),
            'password' => compliantPassword(),
            'password_confirmation' => compliantPassword(),
        ])
        ->assertSessionHasErrors(['password' => 'Choose a password different from your current one.']);

    expect($user->refresh()->must_change_password)->toBeTrue();
});

test('changing your password keeps you signed in on the module pages', function () {
    $user = superAdmin();

    $this->post(route('login.store'), ['login' => $user->email, 'password' => 'password']);
    $this->get(route('admin.users.index'))->assertOk();

    $this->put(route('user-password.update'), [
        'current_password' => 'password',
        'password' => compliantPassword(),
        'password_confirmation' => compliantPassword(),
    ])->assertSessionHasNoErrors();

    // These routes carry `auth.session`, which compares the stored password hash.
    $this->get(route('admin.users.index'))->assertOk();
    $this->assertAuthenticatedAs($user);
});
