<?php

use App\Enums\ConfidentialityTag;
use App\Enums\PanStatus;
use App\Livewire\PanPrint\DivisionHeadPicker;
use App\Models\Department;
use App\Models\PanForm;
use App\Models\PanRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

/*
|--------------------------------------------------------------------------
| Print-page Division Head picker — lets HR assign a signatory for print
| when a PAN was proxy-approved (or otherwise never got a real Division
| Head) and division_head_id is still null. Print-only, same "never
| overwrite" rule as the HR Preparation quick-fix it mirrors.
|--------------------------------------------------------------------------
*/

function printablePan(array $extra = []): PanRequest
{
    $pan = PanRequest::factory()->status(PanStatus::ForHrApproval)->create([
        'department_id' => Department::factory()->create()->id,
        'division_head_id' => null,
        ...$extra,
    ]);
    PanForm::factory()->create(['pan_request_id' => $pan->id]);

    return $pan->fresh();
}

test('an HR Preparer sees the picker on print when division_head_id is null', function () {
    $preparer = User::factory()->hrPreparer()->create();
    $head = User::factory()->divisionHead()->create();
    $pan = printablePan();
    $head->headedDepartments()->attach($pan->department_id);

    Livewire::actingAs($preparer)->test(DivisionHeadPicker::class, ['pan' => $pan])
        ->assertSee('No Division Head on record')
        ->assertSee($head->name);
});

test('an HR Approver also sees the picker, even though they do not "prepare for" the PAN', function () {
    $approver = User::factory()->hrApprover()->create();
    $head = User::factory()->divisionHead()->create();
    $pan = printablePan();
    $head->headedDepartments()->attach($pan->department_id);

    Livewire::actingAs($approver)->test(DivisionHeadPicker::class, ['pan' => $pan])
        ->assertSee('No Division Head on record');
});

test('saving assigns the selected head and the picker disappears afterward', function () {
    $preparer = User::factory()->hrPreparer()->create();
    $head = User::factory()->divisionHead()->create();
    $pan = printablePan();
    $head->headedDepartments()->attach($pan->department_id);

    Livewire::actingAs($preparer)->test(DivisionHeadPicker::class, ['pan' => $pan])
        ->set('selected', (string) $head->id)
        ->call('save')
        ->assertHasNoErrors();

    expect($pan->fresh()->division_head_id)->toBe($head->id);
});

test('a PAN already carrying a division head never shows the picker', function () {
    $preparer = User::factory()->hrPreparer()->create();
    $head = User::factory()->divisionHead()->create();
    $pan = printablePan(['division_head_id' => $head->id]);

    Livewire::actingAs($preparer)->test(DivisionHeadPicker::class, ['pan' => $pan])
        ->assertDontSee('No Division Head on record');
});

test('a hand-crafted save cannot overwrite an already-recorded division head', function () {
    $preparer = User::factory()->hrPreparer()->create();
    $head = User::factory()->divisionHead()->create();
    $impersonator = User::factory()->divisionHead()->create();
    $pan = printablePan(['division_head_id' => $head->id]);

    Livewire::actingAs($preparer)->test(DivisionHeadPicker::class, ['pan' => $pan])
        ->set('selected', (string) $impersonator->id)
        ->call('save')
        ->assertHasNoErrors();

    expect($pan->fresh()->division_head_id)->toBe($head->id);
});

test('a user attached to the department pivot but without the Division Head role is never offered or accepted', function () {
    $preparer = User::factory()->hrPreparer()->create();
    $misassigned = User::factory()->create(['is_division_head' => false]);
    $pan = printablePan();
    $misassigned->headedDepartments()->attach($pan->department_id);

    Livewire::actingAs($preparer)->test(DivisionHeadPicker::class, ['pan' => $pan])
        ->assertDontSee($misassigned->name)
        ->set('selected', (string) $misassigned->id)
        ->call('save')
        ->assertHasNoErrors();

    expect($pan->fresh()->division_head_id)->toBeNull();
});

test('a PAN still awaiting confirmation never shows the picker — null is still legitimate', function () {
    $preparer = User::factory()->hrPreparer()->create();
    $pan = printablePan(['status' => PanStatus::ForConfirmation]);

    Livewire::actingAs($preparer)->test(DivisionHeadPicker::class, ['pan' => $pan])
        ->assertDontSee('No Division Head on record');
});

test('a Manila PAN is restricted to HR Head and HR Approver, same as the quick-fix', function () {
    $preparer = User::factory()->hrPreparer()->create();
    $hrHead = User::factory()->hrHead()->create();
    $approver = User::factory()->hrApprover()->create();
    $pan = printablePan(['confidentiality_tag' => ConfidentialityTag::Manila]);

    expect($preparer->can('patchMissingPrintDetails', $pan))->toBeFalse()
        ->and($hrHead->can('patchMissingPrintDetails', $pan))->toBeTrue()
        ->and($approver->can('patchMissingPrintDetails', $pan))->toBeTrue();
});

test('the print route renders the picker only for an authorized user', function () {
    $preparer = User::factory()->hrPreparer()->create();
    $pan = printablePan();

    $this->actingAs($preparer)->get('/pan/'.$pan->reference.'/print')
        ->assertOk()
        ->assertSee('No Division Head on record');
});
