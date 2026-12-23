<div>
@if ($applies)
  <div class="print-action absolute left-[-260px] top-[-35px] w-56 bg-white text-black shadow-lg p-3 rounded" style="font-family:'Segoe UI Variable Text','Segoe UI',-apple-system,sans-serif">
    <label style="font-size:13px;font-weight:600;display:block;margin-bottom:6px">
      No Division Head on record — assign a signatory for print:
    </label>
    <select wire:model.live="selected" style="width:100%;font-size:13px;padding:4px;border:2px solid {{ $selected === '' ? '#c0392b' : '#70ad47' }};border-radius:4px">
      <option value="">Select Division Head…</option>
      @foreach ($candidates as $candidate)
      <option value="{{ $candidate->id }}">{{ $candidate->name }}</option>
      @endforeach
    </select>
    @error('selected')<div style="color:#c0392b;font-size:12px;margin-top:4px">{{ $message }}</div>@enderror
    <button type="button" wire:click="save" style="margin-top:8px;width:100%;font-size:13px;padding:5px;background:#385623;color:white;border:none;border-radius:4px;cursor:pointer">
      Save & refresh
    </button>
  </div>
@endif
</div>
