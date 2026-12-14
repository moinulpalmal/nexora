<?php

namespace App\Http\Controllers\Settings;

use App\Commands\Settings\UpdateSidebarWidthCommand;
use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\SidebarWidthUpdateRequest;
use Illuminate\Http\RedirectResponse;

class SidebarWidthController extends Controller
{
    /**
     * Remember the width the user dragged the sidebar to.
     *
     * There is no toast: dragging an edge is not an action anyone needs
     * confirmed, and the result is visible on screen already.
     */
    public function update(SidebarWidthUpdateRequest $request, UpdateSidebarWidthCommand $command): RedirectResponse
    {
        $command->handle($request->user(), $request->width());

        return back();
    }
}
