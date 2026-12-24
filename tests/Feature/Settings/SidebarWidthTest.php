<?php

use App\Models\Admin\AuditLog;
use App\Models\User;

/*
|--------------------------------------------------------------------------
| The sidebar's remembered width
|--------------------------------------------------------------------------
|
| The width the user drags the sidebar to is theirs, kept on their own row so
| it follows them between devices (ARCHITECTURE.md §8.3). The bounds here are
| the drag handle's: 192px (12rem) to 384px (24rem).
|
*/

test('a user saves the width they dragged the sidebar to', function () {
    $user = User::factory()->create(['sidebar_width' => null]);

    $this->actingAs($user)
        ->from(route('dashboard'))
        ->patch(route('sidebar-width.update'), ['sidebar_width' => 320])
        ->assertRedirect(route('dashboard'));

    expect($user->refresh()->sidebar_width)->toBe(320);
});

test('the width is shared with every page', function () {
    $user = User::factory()->create(['sidebar_width' => 300]);

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertInertia(fn ($page) => $page->where('sidebarWidth', 300));
});

test('a user who never dragged the sidebar gets the default', function () {
    $user = User::factory()->create(['sidebar_width' => null]);

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertInertia(fn ($page) => $page->where('sidebarWidth', null));
});

test('the bounds are the drag handle\'s', function (int $width) {
    $user = User::factory()->create(['sidebar_width' => null]);

    $this->actingAs($user)
        ->from(route('dashboard'))
        ->patch(route('sidebar-width.update'), ['sidebar_width' => $width])
        ->assertSessionHasNoErrors();

    expect($user->refresh()->sidebar_width)->toBe($width);
})->with([192, 384]);

test('a width outside the handle\'s bounds is refused', function (mixed $width) {
    $user = User::factory()->create(['sidebar_width' => null]);

    $this->actingAs($user)
        ->from(route('dashboard'))
        ->patch(route('sidebar-width.update'), ['sidebar_width' => $width])
        ->assertSessionHasErrors('sidebar_width');

    expect($user->refresh()->sidebar_width)->toBeNull();
})->with([191, 385, 'wide', null]);

test('guests have no row to write to', function () {
    $this->patch(route('sidebar-width.update'), ['sidebar_width' => 320])
        ->assertRedirect(route('login'));
});

test('resizing the sidebar is recorded in the audit trail', function () {
    $user = User::factory()->create(['sidebar_width' => null])->fresh();
    $this->actingAs($user);
    config(['audit.console' => true]);

    $this->patch(route('sidebar-width.update'), ['sidebar_width' => 320]);

    $audit = AuditLog::where('event', 'updated')->sole();

    expect($audit->user_id)->toBe($user->id)
        ->and($audit->new_values)->toBe(['sidebar_width' => 320]);
});
