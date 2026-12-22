<?php

namespace App\Livewire\Maintenance;

use App\Models\ProxyApproverSetting;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * The kill switch + staleness threshold for the temporary Proxy Approver
 * override (see ProxyApprovalEligibility). Sits in Maintenance so the feature
 * can be dialed back once backlogs clear, without a code change.
 */
#[Layout('layouts.app')]
#[Title('Proxy Approver — PANDA')]
class ProxyApproverSettings extends Component
{
    public bool $enabled = true;

    /** Minutes — can go as low as 1 ("near-instant") up to 90 days. */
    public int $thresholdMinutes = 20160;

    public function mount(): void
    {
        $settings = ProxyApproverSetting::current();
        $this->enabled = $settings->enabled;
        $this->thresholdMinutes = $settings->threshold_minutes;
    }

    /** Live "= Xd Xh Xm" readout beside the field, so whoever's setting this sees exactly what they're choosing. */
    public function thresholdPreview(): string
    {
        return ProxyApproverSetting::formatMinutes($this->thresholdMinutes);
    }

    public function save(): void
    {
        $this->validate([
            'thresholdMinutes' => 'required|integer|min:1|max:129600', // 1 minute .. 90 days
        ], [], ['thresholdMinutes' => 'threshold']);

        ProxyApproverSetting::current()->update([
            'enabled' => $this->enabled,
            'threshold_minutes' => $this->thresholdMinutes,
        ]);

        $this->js("showToast('Proxy Approver settings saved.')");
    }

    public function render()
    {
        return view('livewire.maintenance.proxy-approver-settings');
    }
}
