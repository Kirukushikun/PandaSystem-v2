<?php

namespace App\Models;

use App\Enums\UserSource;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
 * Local profile + permissions only. No password column — credentials are checked
 * against the external company system (ExternalAuthenticator). Roles are the 8
 * fixed booleans below + Gates/Policies; deliberately no spatie/laravel-permission.
 */
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, SoftDeletes;

    protected $fillable = [
        'external_id', 'username', 'email', 'name', 'position', 'farm_id',
        'is_requestor', 'is_division_head', 'is_hr_preparer',
        'is_hr_approver', 'is_final_approver',
        'is_hr_head', 'is_dh_head', 'is_admin', 'is_proxy_approver',
        'esign_path', 'source',
    ];

    protected $hidden = ['remember_token'];

    protected function casts(): array
    {
        return [
            'is_requestor' => 'boolean',
            'is_division_head' => 'boolean',
            'is_hr_preparer' => 'boolean',
            'is_hr_approver' => 'boolean',
            'is_final_approver' => 'boolean',
            'is_hr_head' => 'boolean',
            'is_dh_head' => 'boolean',
            'is_admin' => 'boolean',
            'is_proxy_approver' => 'boolean',
            'source' => UserSource::class,
        ];
    }

    public function farm(): BelongsTo
    {
        return $this->belongsTo(Farm::class);
    }

    /** Departments this user may raise PANs for ("Requests for"). */
    public function requestorDepartments(): BelongsToMany
    {
        return $this->belongsToMany(Department::class, 'department_user_requestor');
    }

    /** Departments this user heads (independent of requesting; co-heads allowed). */
    public function headedDepartments(): BelongsToMany
    {
        return $this->belongsToMany(Department::class, 'department_user_head');
    }

    /**
     * Where this account lands after signing in — its role's own queue, never a
     * module it can't open (one-role accounts 403'd on the old /requests default).
     */
    public function landingRoute(): string
    {
        return match (true) {
            // Admin first: PAN modules are closed to admins, so never land on one.
            $this->is_admin => route('admin.users'),
            $this->is_requestor => route('requests.index'),
            $this->is_division_head, $this->is_dh_head => route('division.queue'),
            $this->is_hr_preparer => route('preparation.queue'),
            $this->is_hr_approver => route('hr-approval.queue'),
            $this->is_final_approver => route('final-approval.queue'),
            $this->is_admin => route('admin.users'),
            // Proxy Approver is an add-on grant, not a primary identity — only
            // decides landing for an account that holds no other role.
            $this->is_proxy_approver => route('proxy-approval.queue'),
            default => route('help.glossary'), // no roles: the one page everyone may see
        };
    }

    /**
     * Bridge to PanWorkflow's transition table: checks the stage-permission key
     * an action carries ('requestor', 'division_head', …) against the booleans.
     */
    public function hasStagePermission(string $stage): bool
    {
        return match ($stage) {
            'requestor' => $this->is_requestor,
            'division_head' => $this->is_division_head,
            'hr_preparer' => $this->is_hr_preparer,
            'hr_approver' => $this->is_hr_approver,
            'final_approver' => $this->is_final_approver,
            default => false,
        };
    }
}
