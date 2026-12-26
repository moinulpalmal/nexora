<?php

use App\Enums\ProjectManagement\ProjectStage;
use App\Models\Admin\Company;
use App\Models\ProjectManagement\Project;
use App\Models\ProjectManagement\ProjectMember;
use App\Models\ProjectManagement\ProjectTask;
use App\Models\ProjectManagement\TenderDocument;
use App\Models\ProjectManagement\TenderDocumentFile;

/*
|--------------------------------------------------------------------------
| The task dialog and the PDF preview, driven in a real browser
|--------------------------------------------------------------------------
|
| Two faults a feature test cannot see, because each lived in the markup
| alone: the task dialog posted its assignee under a name the request does not
| read, so no task could be saved from the screen, and the document viewer
| sandboxed its PDF frame, which stops Chrome starting its PDF reader.
| Headless Chromium has no PDF reader, so the frame is checked for the
| attribute rather than for a rendered page.
|
*/

/**
 * A signed-in super admin on an Upcoming project with one team member.
 *
 * @return array{0: Project, 1: ProjectMember, 2: string}
 */
function taskFormFixture(): array
{
    $company = Company::factory()->create();
    $actor = superAdmin();
    $actor->forceFill(['selected_company_id' => $company->id])->saveQuietly();
    test()->actingAs($actor);

    $project = Project::factory()->for($company)->inStage(ProjectStage::Upcoming)->create();
    $member = ProjectMember::factory()->for($project)->create();

    return [$project, $member, route('projects.management.upcoming.show', $project, absolute: false)];
}

test('a task is added from the dialog', function () {
    [, $member, $url] = taskFormFixture();

    $page = visit($url.'?tab=tasks')
        ->click('[data-test="add-task"]')
        ->click('[data-test="task-member"]')
        ->click('li[role="option"]:has-text("'.$member->employee->name.'")')
        ->fill('name', 'Order the steel')
        ->fill('deadline', today()->addDays(5)->toDateString())
        ->click('[data-test="save-task"]')
        ->waitForText('Task created.');

    expect(ProjectTask::query()->sole()->project_member_id)->toBe($member->id);

    $page->assertNoJavaScriptErrors();
});

test('the PDF preview frame is not sandboxed', function () {
    [$project, , $url] = taskFormFixture();
    $document = TenderDocument::factory()->for($project)->create();
    TenderDocumentFile::factory()->for($document, 'document')->create(['original_name' => 'licence.pdf', 'mime' => 'application/pdf']);

    $page = visit($url.'?tab=documents')
        ->click('[data-test="tender-document-files-button"]')
        ->click('[data-test="view-tender-document-file"]')
        ->assertPresent('[data-test="viewer-pdf"]');

    expect($page->script('(() => document.querySelector("[data-test=\'viewer-pdf\']").hasAttribute("sandbox"))();'))
        ->toBeFalse();
});
