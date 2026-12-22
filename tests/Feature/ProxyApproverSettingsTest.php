<?php

use App\Livewire\Maintenance\ProxyApproverSettings;
use App\Models\ProxyApproverSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->actingAs(User::factory()->admin()->create());
});

test('the default threshold is 14 days, expressed in minutes', function () {
    expect(ProxyApproverSetting::current()->threshold_minutes)->toBe(20160)
        ->and(ProxyApproverSetting::current()->thresholdLabel())->toBe('14d');
});

test('an admin can set the threshold as low as 1 minute for a near-instant override', function () {
    Livewire::test(ProxyApproverSettings::class)
        ->set('thresholdMinutes', 1)
        ->call('save')
        ->assertHasNoErrors();

    expect(ProxyApproverSetting::current()->threshold_minutes)->toBe(1);
});

test('0 minutes and anything past 90 days are rejected', function () {
    Livewire::test(ProxyApproverSettings::class)
        ->set('thresholdMinutes', 0)
        ->call('save')
        ->assertHasErrors(['thresholdMinutes' => 'min']);

    Livewire::test(ProxyApproverSettings::class)
        ->set('thresholdMinutes', 129601)
        ->call('save')
        ->assertHasErrors(['thresholdMinutes' => 'max']);
});

test('the live preview formats minutes as days/hours/minutes', function () {
    Livewire::test(ProxyApproverSettings::class)
        ->set('thresholdMinutes', 90)
        ->assertSee('1h 30m');
});
