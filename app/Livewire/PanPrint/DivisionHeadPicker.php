<?php

namespace App\Livewire\PanPrint;

use App\Enums\ConfidentialityTag;
use App\Enums\PanStatus;
use App\Models\PanRequest;
use App\Models\User;
use Illuminate\Support\Collection;
use Livewire\Component;

/**
 * Screen-only control embedded directly on the print page (resources/views/pan-print.blade.php),
 * hidden under @media print — lets HR assign a Division Head signatory for print when the PAN
 * was proxy-approved and never got a real one (division_head_id stayed null). Print-only in
 * effect, same "never overwrite" rule as HrPreparation\Show's quick-fix: it only ever fills the
 * gap, never replaces a real Division Head's own recorded action.
 */
class DivisionHeadPicker extends Component
{
    public PanRequest $pan;

    public string $selected = '';

    /** Statuses where division_head_id should already be set — the PAN has moved past confirmation. */
    private const NEEDS_DIVISION_HEAD_STATUSES = [
        PanStatus::ForHrApproval, PanStatus::ForFinalApproval, PanStatus::Approved,
        PanStatus::Served, PanStatus::Unserved, PanStatus::Filed,
    ];

    public function mount(PanRequest $pan): void
    {
        $this->pan = $pan;
    }

    private function applies(): bool
    {
        return $this->pan->division_head_id === null
            && in_array($this->pan->status, self::NEEDS_DIVISION_HEAD_STATUSES, true)
            && auth()->user()->can('patchMissingPrintDetails', $this->pan);
    }

    /**
     * department_user_head can carry names attached for other reasons (e.g. a
     * stale/mis-provisioned row) without the actual Division Head role — filter
     * down to real is_division_head accounts so the print signatory list only
     * ever offers someone who could genuinely act on this PAN.
     */
    private function candidates(): Collection
    {
        return $this->pan->confidentiality_tag === ConfidentialityTag::Manila
            ? User::where('is_dh_head', true)->orderBy('name')->get()
            : $this->pan->department->heads()->where('is_division_head', true)->orderBy('name')->get();
    }

    public function save(): void
    {
        $this->authorize('patchMissingPrintDetails', $this->pan);

        $this->validate(['selected' => 'required|integer|exists:users,id']);

        $this->pan->refresh();

        // Never overwrite an already-recorded Division Head — only ever fill the gap.
        // Hand-crafted ids are also rejected here if they're not a real candidate.
        if ($this->pan->division_head_id === null
            && in_array($this->pan->status, self::NEEDS_DIVISION_HEAD_STATUSES, true)
            && $this->candidates()->contains('id', (int) $this->selected)) {
            $this->pan->update(['division_head_id' => (int) $this->selected]);
        }

        // copy.blade.php was rendered statically alongside this component, not
        // reactively bound to it — a full reload is the only way the printed
        // signature block picks up the new value.
        $this->js('window.location.reload()');
    }

    public function render()
    {
        $applies = $this->applies();

        return view('livewire.pan-print.division-head-picker', [
            'applies' => $applies,
            'candidates' => $applies ? $this->candidates() : collect(),
        ]);
    }
}
