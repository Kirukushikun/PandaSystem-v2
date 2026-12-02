<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // One gate per permission boolean (5 stages + 3 flags). Names match
        // PanWorkflow's 'by' keys. Route groups check these; per-record rules
        // (ownership, Manila/Tarlac) live in the policies — never in the sidebar.
        // Every PAN-handling gate is closed to Admin accounts (compliance): even a
        // self-granted role can't open a workflow module — see PanRequestPolicy::before.
        Gate::define('requestor', fn (User $u) => ! $u->is_admin && $u->is_requestor);
        // DH Head works the same Division Head screens (Manila-only lens),
        // so the route gate admits both; the policy decides per record.
        Gate::define('division_head', fn (User $u) => ! $u->is_admin && ($u->is_division_head || $u->is_dh_head));
        Gate::define('hr_preparer', fn (User $u) => ! $u->is_admin && $u->is_hr_preparer);
        Gate::define('hr_approver', fn (User $u) => ! $u->is_admin && $u->is_hr_approver);
        Gate::define('final_approver', fn (User $u) => ! $u->is_admin && $u->is_final_approver);
        Gate::define('hr_head', fn (User $u) => ! $u->is_admin && $u->is_hr_head);
        Gate::define('dh_head', fn (User $u) => ! $u->is_admin && $u->is_dh_head);
        Gate::define('admin', fn (User $u) => $u->is_admin);
        // Temporary override for stalled Division Head approvals — see ProxyApprovalEligibility
        // for the per-record staleness/kill-switch check enforced on top of this.
        Gate::define('proxy_approver', fn (User $u) => ! $u->is_admin && $u->is_proxy_approver);
        // Employee roster CRUD (Administration → Employees): admins own it, but HR
        // Preparers are the ones who actually know when someone's hired, so they get
        // in too. Removal stays admin-only — see EmployeePolicy::delete.
        Gate::define('manage_roster', fn (User $u) => $u->is_admin || $u->is_hr_preparer);
    }
}
