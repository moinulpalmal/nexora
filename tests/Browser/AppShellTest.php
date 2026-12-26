<?php

use App\Models\Admin\Company;
use App\Models\Hrm\Department;

/*
|--------------------------------------------------------------------------
| Two faults only a browser can see
|--------------------------------------------------------------------------
|
| The header's controls were pushed off a narrow screen by breadcrumbs that
| would not shrink, and the Department dialog threw away the page's state on
| save, which closed it under "Save & add another" and reported the panel as a
| vanished row. Neither leaves a trace a feature test could read.
|
*/

function shellActor(): Company
{
    $company = Company::factory()->create(['name' => 'A Company With A Rather Long Trading Name']);
    $actor = superAdmin();
    $actor->forceFill(['selected_company_id' => $company->id])->saveQuietly();
    test()->actingAs($actor);

    return $company;
}

test('the header controls stay on a phone screen', function () {
    shellActor();

    $page = visit('/hrm/departments')->resize(390, 844)
        ->assertPresent('[data-test="notification-bell"]');

    expect($page->script('(() => Math.max(...[...document.querySelectorAll(\'[data-test="company-switcher"], [data-test="training-help"], [data-test="notification-bell"]\')].map((el) => el.getBoundingClientRect().right)) <= window.innerWidth)();'))
        ->toBeTrue();
});

test('save & add another keeps the department dialog open', function () {
    shellActor();

    $page = visit('/hrm/departments')
        ->click('[data-test="new-department"]')
        ->fill('code', 'OPS')
        ->fill('name', 'Operations')
        ->click('dialog[open] button:has-text("Save & add another")')
        ->waitForText('Department created.')
        ->assertVisible('dialog[open]')
        ->assertDontSee('no longer in this list')
        ->assertNoJavaScriptErrors();

    expect(Department::withoutGlobalScopes()->count())->toBe(1);
});
