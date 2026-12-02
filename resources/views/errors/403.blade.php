@php
  $isAdmin = auth()->check() && auth()->user()->is_admin;
  $home = auth()->check() ? auth()->user()->landingRoute() : route('login');
@endphp
@component('layouts.app', ['title' => 'Not authorized — PANDA'])
  <div style="max-width:520px;margin:12vh auto;text-align:center;padding:0 16px">
    <p class="crumb">403 · Not authorized</p>
    <h2 style="margin:8px 0 12px">You are not allowed to view this page</h2>
    @if ($isAdmin)
      <p style="color:var(--ink-3);line-height:1.6">
        For compliance, Administrator accounts cannot view, open, print or act on PANs
        or any workflow module — even if workflow access has been granted to this account.
        This attempt may be reviewed.
      </p>
    @else
      <p style="color:var(--ink-3);line-height:1.6">
        {{ $exception->getMessage() && $exception->getMessage() !== 'This action is unauthorized.'
            ? $exception->getMessage()
            : 'Your account does not have permission to open this page or record.' }}
      </p>
    @endif
    <p style="margin-top:20px"><a class="btn" href="{{ $home }}" wire:navigate>Go back to my home</a></p>
  </div>
@endcomponent
