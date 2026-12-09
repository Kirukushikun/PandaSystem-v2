# Employee Sync API — Integration Guide

Outbound, read-only: lets another internal system pull PandaSystem-v2's employee roster
instead of maintaining its own copy. Built 2026-10-07 for FAMS (Fixed Asset Management
System)'s manual "Sync employees" button — no automatic polling on either side, no webhook,
no push. Any other internal system can use the same endpoint the same way.

---

## 1. Endpoint

```
GET /api/v1/employees
```

Read-only. GET only — there is no corresponding write endpoint, and none is planned; employee
data is still owned and edited exclusively through Admin → Employees in this app.

No pagination — one request returns every employee, active and separated alike. Fine for a
manual, occasional sync; would need revisiting (cursor/paging) if a consumer ever polls this
on a schedule instead.

## 2. Auth

A single static bearer token, shared out of band between whoever administers each side —
never generated or rotated automatically, never stored in the database.

```
Authorization: Bearer <token>
```

- PandaSystem-v2 side: `EMPLOYEE_SYNC_API_KEY` in `.env` → `config('services.employee_sync.api_key')`.
- Compared with `hash_equals()` (timing-safe) against the request's bearer token.
- **Blank/unset key → every request 401s.** This fails closed, not open — the endpoint exists
  and responds either way, it just never authenticates until a real key is set.
- Wrong or missing token also 401s, with the same generic message either way (a client can't
  distinguish "feature not configured here" from "your key is wrong").
- No session, no CSRF, no cookie — this is a stateless machine-to-machine call, registered via
  its own `routes/api.php` (Laravel's `api` routing group), entirely separate from the `web`
  routes/session guard everything else in this app uses.

To generate a key:
```
php artisan tinker --execute="echo Str::random(48);"
```
Set the same value in both this app's `.env` and the consuming system's own config — there are
two independent copies of one shared secret, not one value either side fetches from the other.

## 3. Response shape

```json
{
  "employees": [
    {
      "employee_no": "EMP-01600",
      "name": "PELENDIANA, NATHANIEL Fernandez",
      "position": "Farm Helper",
      "farm": "BFC",
      "department": "Poultry",
      "status": "active",
      "updated_at": "2026-10-07T03:12:45.000000Z"
    }
  ]
}
```

| Field | Source | Notes |
|---|---|---|
| `employee_no` | `employees.employee_no` | Stable business key (e.g. `EMP-01600`). The numeric `employees.id` is also stable but isn't exposed here — match on `employee_no`. |
| `name` | `employees.name` | `"Surname, First Name M.I."` format. |
| `position` | `employees.position` | Plain string, no enum. |
| `farm` | `farms.name` via the FK | PandaSystem's own code, unmapped — see §4. |
| `department` | `departments.name` via the FK | PandaSystem's own full name, unmapped. |
| `status` | derived from `employees.deleted_at` | `"active"` when null, `"separated"` when soft-deleted. |
| `updated_at` | `employees.updated_at` | ISO 8601. Not currently used for incremental sync (no pagination/since-param exists yet), but there for a consumer that wants to diff. |

## 4. Known data caveats — read before mapping farm/department on the consuming side

**Farms**: PandaSystem-v2's `farms` table currently holds exactly 5 codes —
`BDL, BFC, BRD, PFC, RH` (see `database/seeders/ReferenceDataSeeder::FARMS`). **`BDL` and `BRD`
are two separate codes for the same real farm** (both print as "Brookdale Farms Corporation" on
the PAN letterhead) — a known duplicate in this app's own reference data, deliberately left
unconsolidated as of 2026-11-19 pending a later cleanup. Any consumer matching on farm code
should treat them as equivalent on its own side rather than assuming PandaSystem will merge them
first.

**Departments**: `departments.name` holds the full name (`Accounting`, `Audit`, `Feedmill`,
`General Services`, `Human Resources`, `IT and Security Services`, `Poultry`, `Purchasing`,
`Sales & Marketing`, `Swine`, `Treasury` — 11 total, see the same seeder). No known duplicates
or aliasing issues here as of this writing.

**Separation**: PandaSystem-v2 has no separate "resigned" vs. "removed" status — `status` is
purely soft-delete-derived. If a consumer needs to distinguish those, that distinction doesn't
exist on this side yet and would need to be added here first.

## 5. Current consumers

**FAMS** (Fixed Asset Management System) — the only consumer as of this writing. Its own mapping
of PandaSystem-v2's farm codes, agreed 2026-11-19:

| PandaSystem-v2 farm | FAMS farm |
|---|---|
| `BFC` | `BFC` |
| `PFC` | `PFC` |
| `RH` | `RH` |
| `BDL` | `BDL` |
| `BRD` | `BDL` (same real farm as `BDL` — see §4) |
| *(none)* | `BBGC` — no PandaSystem-v2 equivalent, FAMS-only |
| *(none)* | `HATCHERY` — no PandaSystem-v2 equivalent, FAMS-only |

FAMS matches employees on `employee_no`. All farm/department mapping happens entirely on the
FAMS side — this endpoint returns PandaSystem-v2's own names unmodified, per §3.

## 6. Files

- `app/Http/Controllers/Api/EmployeeSyncController.php` — the endpoint itself.
- `routes/api.php` — registers it in Laravel's stateless `api` group (see `bootstrap/app.php`'s
  `withRouting(api: ...)`).
- `config/services.php` → `'employee_sync'` → `.env`'s `EMPLOYEE_SYNC_API_KEY`.
- `tests/Feature/EmployeeSyncApiTest.php` — auth (missing/wrong/blank-key), soft-deleted
  employees included with `status: separated`, no session/CSRF required.

## 7. Adding a new consumer

1. Generate a key (§2) if the new consumer can't share PandaSystem-v2's existing one with FAMS
   (sharing is fine if both are trusted equally — there's no per-consumer scoping on this
   endpoint today, it's one key for anyone who has it).
2. Give the consuming system: this doc, the base URL, and the key (out of band — not through
   chat/cross-session messages by default; confirm with whoever owns PandaSystem-v2 first).
3. Tell the consumer about §4's `BDL`/`BRD` caveat up front — it's the one surprise in otherwise
   plain pass-through data.
