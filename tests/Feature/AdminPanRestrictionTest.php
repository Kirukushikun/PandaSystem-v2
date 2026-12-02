<?php

use App\Enums\ConfidentialityTag;
use App\Enums\PanStatus;
use App\Models\PanRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('an admin who granted themselves every workflow role still cannot view or print a PAN', function () {
    $admin = User::factory()->admin()->create([
        'is_requestor' => true, 'is_division_head' => true, 'is_dh_head' => true,
        'is_hr_preparer' => true, 'is_hr_head' => true, 'is_hr_approver' => true,
        'is_final_approver' => true, 'is_proxy_approver' => true,
    ]);
    $pan = PanRequest::factory()->status(PanStatus::ForHrApproval)->create(['confidentiality_tag' => ConfidentialityTag::Manila]);

    $this->actingAs($admin);

    expect($admin->can('view', $pan))->toBeFalse()
        ->and($admin->can('approveHr', $pan))->toBeFalse();

    $this->get(route('pan.print', $pan->reference))->assertForbidden();
    $this->get(route('hr-approval.queue'))->assertForbidden()->assertSee('compliance');
    $this->get(route('division.queue'))->assertForbidden();
    $this->get(route('requests.index'))->assertForbidden();
    $this->get(route('preparation.queue'))->assertForbidden();
});

test('an admin lands on the admin area even with workflow roles', function () {
    $admin = User::factory()->admin()->create(['is_requestor' => true]);

    expect($admin->landingRoute())->toBe(route('admin.users'));
});

test('the audit trail shows admins no PAN reference or filing details', function () {
    $pan = PanRequest::factory()->status(PanStatus::Filed)->create(['filed_at' => now()]);
    $this->actingAs(User::factory()->admin()->create());

    $this->get(route('maintenance.logs'))
        ->assertOk()
        ->assertDontSee($pan->reference)
        ->assertDontSee($pan->employee->name);
});
