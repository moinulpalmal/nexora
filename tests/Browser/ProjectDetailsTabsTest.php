<?php

use App\Enums\ProjectManagement\ProjectStage;
use App\Models\Admin\Company;
use App\Models\ProjectManagement\Project;
use App\Models\ProjectManagement\ProjectMember;

/*
|--------------------------------------------------------------------------
| The Project Details page is tabbed, driven in a real browser
|--------------------------------------------------------------------------
|
| The open tab lives in the address (`?tab=`, owner, 2026-12-24). What a
| feature test cannot answer: whether a click changes the address without
| reloading the page, whether a refresh or a saved dialog stays on the tab, and
| whether the Overview's View links switch tabs.
|
*/

/**
 * A signed-in super admin and an Upcoming project with a tender and one team member.
 *
 * @return array{0: Project, 1: string}
 */
function projectWithTabs(): array
{
    $company = Company::factory()->create();
    $actor = superAdmin();
    $actor->forceFill(['selected_company_id' => $company->id])->saveQuietly();
    test()->actingAs($actor);

    $project = Project::factory()->for($company)->tendered()->inStage(ProjectStage::Upcoming)->create();
    ProjectMember::factory()->for($project)->create(['role' => 'Site Engineer']);

    return [$project, route('projects.management.upcoming.show', $project, absolute: false)];
}

test('the page opens on Overview with its summary', function () {
    [$project, $url] = projectWithTabs();

    visit($url)
        ->assertSee('Key facts')
        ->assertPresent('[data-test="summary-documents"]')
        ->assertPresent('[data-test="tile-budget"]')
        ->assertNoJavaScriptErrors();
});

test('a tab click changes the address and a refresh keeps the tab', function () {
    [$project, $url] = projectWithTabs();

    $page = visit($url)
        ->click('[data-test="project-tab-team"]')
        ->assertSee('Site Engineer')
        ->assertDontSee('Key facts')
        ->assertQueryStringHas('tab', 'team');

    $page->refresh()
        ->assertSee('Site Engineer')
        ->assertQueryStringHas('tab', 'team')
        ->assertNoJavaScriptErrors();

    $page->click('[data-test="project-tab-overview"]')->assertSee('Key facts');

    expect((string) $page->script('window.location.search'))->toBe('');
});

test('a View link on Overview switches to its tab', function () {
    [$project, $url] = projectWithTabs();

    visit($url)
        ->click('[data-test="summary-products-view"]')
        ->assertQueryStringHas('tab', 'products')
        ->assertSee('No tender products yet')
        ->assertNoJavaScriptErrors();
});

test('an unknown tab falls back to Overview', function () {
    [$project, $url] = projectWithTabs();

    visit($url.'?tab=nonsense')
        ->assertSee('Key facts')
        ->assertNoJavaScriptErrors();
});

test('saving a dialog on the Team tab stays on the Team tab', function () {
    [$project, $url] = projectWithTabs();

    visit($url.'?tab=team')
        ->click('[data-test="edit-project-member"]')
        ->assertVisible('dialog[open]')
        ->fill('#role', 'Lead Engineer')
        ->click('[data-test="save-project-member-role"]')
        ->waitForText('Lead Engineer')
        ->assertQueryStringHas('tab', 'team')
        ->assertDontSee('Key facts')
        ->assertNoJavaScriptErrors();
});
