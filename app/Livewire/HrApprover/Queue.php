<?php

namespace App\Livewire\HrApprover;

use App\Enums\PanStatus;
use App\Models\PanRequest;
use App\Services\PanWorkflow;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use App\Livewire\Concerns\FiltersPanRequests;
use App\Livewire\Concerns\WithPerPage;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('HR Approval Queue — PANDA')]
class Queue extends Component
{
    use FiltersPanRequests;
    use WithPagination;
    use WithPerPage;

    public string $search = '';

    public string $filter = 'awaiting'; // awaiting | later

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedFilter(): void
    {
        $this->resetPage();
    }

    // Return-to-preparer reason modal
    public bool $showModal = false;

    public ?int $target = null;

    public string $reason = '';

    public string $details = '';

    /** Bulk selection — PAN ids as strings (checkbox values dehydrate as strings). May span pages. */
    public array $selected = [];

    public function approve(int $id): void
    {
        $pan = PanRequest::findOrFail($id);
        $this->authorize('approveHr', $pan);

        $pan->update([
            'status' => app(PanWorkflow::class)->apply($pan->status, 'approve_hr'),
            'hr_approver_id' => auth()->id(),
        ]);
        $this->js("showToast('{$pan->reference} approved — forwarded to the Final Approver.')");
    }

    /** Toggles every id on the CURRENT page in/out of the selection; ids already selected on other pages are left alone. */
    public function toggleAll(): void
    {
        $ids = $this->visibleIds();
        $allOnPageSelected = $ids !== [] && array_diff($ids, $this->selected) === [];

        $this->selected = $allOnPageSelected
            ? array_values(array_diff($this->selected, $ids))
            : array_values(array_unique([...$this->selected, ...$ids]));
    }

    public function approveSelected(): void
    {
        if ($this->selected === []) {
            $this->js("showToast('Select at least one PAN first.')");

            return;
        }

        $pans = PanRequest::findMany($this->selected);
        $count = 0;
        foreach ($pans as $pan) {
            // Defensive — the queue is already scoped to ForHrApproval, so this should
            // always pass; never lets one unexpected row abort the whole batch.
            if (! auth()->user()->can('approveHr', $pan)) {
                continue;
            }

            $pan->update([
                'status' => app(PanWorkflow::class)->apply($pan->status, 'approve_hr'),
                'hr_approver_id' => auth()->id(),
            ]);
            $count++;
        }

        $this->selected = [];
        $this->js("showToast('{$count} PAN(s) approved — forwarded to the Final Approver.')");
    }

    /** Arms and opens the reason modal — server state, so re-renders can't shut it. */
    public function startReason(int $id): void
    {
        $this->target = $id;
        $this->reason = '';
        $this->details = '';
        $this->resetErrorBag();
        $this->showModal = true;
    }

    public function submitReason(): void
    {
        $pan = PanRequest::findOrFail($this->target);
        $this->authorize('returnToPreparer', $pan);

        $this->validate([
            'reason' => 'required|string|max:255',
            'details' => 'required_if:reason,Custom reason…|nullable|string|max:1000',
        ], ['details.required_if' => 'Describe the custom reason in the details field.']);

        $from = $pan->status;
        $to = app(PanWorkflow::class)->apply($from, 'return_to_preparer');

        $pan->update(['status' => $to]);
        $pan->returns()->create([
            'action' => 'return_to_preparer',
            'from_status' => $from,
            'to_status' => $to,
            'reason' => $this->reason,
            'details' => $this->details ?: null,
            'returned_by' => auth()->id(),
        ]);

        $this->js("showToast('{$pan->reference} returned to the HR Preparer with your reason.')");
        $this->reset('showModal', 'target', 'reason', 'details');
    }

    /** Filters/search/sort only — shared by render() and visibleIds() so they can never drift apart. */
    protected function listQuery(): Builder
    {
        $later = [PanStatus::ForFinalApproval, PanStatus::Approved, PanStatus::Served, PanStatus::Filed];

        return PanRequest::query()
            ->when($this->filter === 'awaiting', fn (Builder $q) => $q->where('status', PanStatus::ForHrApproval))
            ->when($this->filter === 'later', fn (Builder $q) => $q->whereIn('status', $later))
            ->when($this->search !== '', function (Builder $q) {
                $q->where(fn (Builder $q) => $q
                    ->where('reference', 'like', "%{$this->search}%")
                    ->orWhere('action_type', 'like', '%'.str_replace(' ', '-', strtolower($this->search)).'%')
                    ->orWhereHas('employee', fn (Builder $q) => $q->where('name', 'like', "%{$this->search}%")));
            })
            ->tap(fn (Builder $q) => $this->applyPanFiltersAndSort($q));
    }

    /** Ids on the CURRENT page only — same query as render(), same page Livewire is tracking. */
    protected function visibleIds(): array
    {
        return $this->listQuery()->paginate($this->perPage)
            ->getCollection()->pluck('id')->map(fn (int $id) => (string) $id)->all();
    }

    public function render()
    {
        $later = [PanStatus::ForFinalApproval, PanStatus::Approved, PanStatus::Served, PanStatus::Filed];

        $pans = $this->listQuery()
            ->with(['employee.department', 'form.preparedBy'])
            ->paginate($this->perPage);

        // Three stats, one aggregate pass (conditions are mixed, so CASE sums not GROUP BY).
        $laterIn = implode(',', array_fill(0, count($later), '?'));
        $stats = PanRequest::query()->selectRaw("
            sum(case when status = ? then 1 else 0 end) as awaiting,
            sum(case when status = ? then 1 else 0 end) as with_final,
            sum(case when status in ({$laterIn}) and hr_approver_id is not null
                     and updated_at between ? and ? then 1 else 0 end) as approved
        ", [
            PanStatus::ForHrApproval->value,
            PanStatus::ForFinalApproval->value,
            ...array_map(fn ($s) => $s->value, $later),
            now()->startOfMonth(), now()->endOfMonth(),
        ])->toBase()->first();

        return view('livewire.hr-approver.queue', [
            'pans' => $pans,
            'modalPan' => $this->target ? PanRequest::find($this->target) : null,
            'stats' => [
                'awaiting' => (int) $stats->awaiting,
                'withFinal' => (int) $stats->with_final,
                'approved' => (int) $stats->approved,
            ],
        ]);
    }
}
