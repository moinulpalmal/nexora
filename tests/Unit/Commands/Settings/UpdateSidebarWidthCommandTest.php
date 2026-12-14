<?php

use App\Commands\Settings\UpdateSidebarWidthCommand;
use App\Models\User;
use App\Repositories\Admin\UserRepository;

/*
|--------------------------------------------------------------------------
| Remembering the sidebar's width — without a database
|--------------------------------------------------------------------------
|
| One column of the actor's own row, so the command has no guard to prove. What
| is worth stating is that it writes through the repository (ARCHITECTURE.md
| §7) and touches nothing else — that is what keeps the change audited.
|
*/

test('the width is written through the repository, alone', function () {
    $user = (new User)->forceFill(['id' => 1]);

    $users = Mockery::mock(UserRepository::class);
    $users->shouldReceive('updateDetails')
        ->once()
        ->with($user, ['sidebar_width' => 320]);

    $result = (new UpdateSidebarWidthCommand($users))->handle($user, 320);

    expect($result->ok)->toBeTrue();
});
