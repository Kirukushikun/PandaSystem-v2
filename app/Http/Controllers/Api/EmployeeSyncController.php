<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Read-only employee feed for other internal systems to sync from — built for
 * FAMS (Fixed Asset Management System)'s manual "Sync employees" button, no
 * automatic polling on either side. Not tied to a logged-in user or Gate —
 * this is machine-to-machine, authenticated by a single static bearer token
 * from .env (config('services.employee_sync.api_key')), never stored in the
 * database. GET only; never writes anything.
 */
class EmployeeSyncController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $key = config('services.employee_sync.api_key');

        // Blank config or a mismatched/missing token both 401 — never distinguish
        // the two in the response, so a guess can't tell "wrong key" from
        // "feature not configured here."
        abort_if($key === '' || ! hash_equals($key, (string) $request->bearerToken()), 401, 'Invalid or missing API key.');

        $employees = Employee::withTrashed()
            ->with(['farm', 'department'])
            ->orderBy('id')
            ->get()
            ->map(fn (Employee $employee) => [
                'employee_no' => $employee->employee_no,
                'name' => $employee->name,
                'position' => $employee->position,
                // Plain farms.name / departments.name — no mapping applied here.
                // PandaSystem currently carries BDL and BRD as two separate farm
                // codes for the same real farm (known, deliberately left as-is
                // for now) — map on the receiving end if that distinction matters.
                'farm' => $employee->farm->name,
                'department' => $employee->department->name,
                'status' => $employee->deleted_at === null ? 'active' : 'separated',
                'updated_at' => $employee->updated_at->toISOString(),
            ]);

        return response()->json(['employees' => $employees]);
    }
}
