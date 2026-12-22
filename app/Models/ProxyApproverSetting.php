<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Singleton (id=1) — on/off switch and staleness threshold for the temporary
 * Proxy Approver override. See ProxyApprovalEligibility for how it's applied.
 *
 * Threshold is stored in MINUTES (not days) so it can go as low as "near-
 * instant" — HR asked for this after a Wage Order PAN got stuck waiting on a
 * Division Head. Whole-day values still work fine: just type days * 1440.
 */
class ProxyApproverSetting extends Model
{
    protected $fillable = ['enabled', 'threshold_minutes'];

    /**
     * Defaults for a brand-new (never-saved) instance — e.g. the very first
     * firstOrCreate(['id' => 1]) on an empty table. Without these, Eloquent
     * doesn't read back the migration's column defaults into the in-memory
     * model after insert, so a fresh row would read as enabled=null/
     * threshold_minutes=null in this same request instead of true/20160.
     */
    protected $attributes = [
        'enabled' => true,
        'threshold_minutes' => 20160,
    ];

    protected function casts(): array
    {
        return [
            'enabled' => 'boolean',
            'threshold_minutes' => 'integer',
        ];
    }

    public static function current(): self
    {
        return static::query()->firstOrCreate(['id' => 1]);
    }

    /** Compact "Xd Xh Xm" rendering of a minute count — used here and on the editing screen's live preview. */
    public static function formatMinutes(int $minutes): string
    {
        $minutes = max(0, $minutes);
        $days = intdiv($minutes, 1440);
        $hours = intdiv($minutes % 1440, 60);
        $mins = $minutes % 60;

        $parts = [];
        if ($days > 0) {
            $parts[] = "{$days}d";
        }
        if ($hours > 0) {
            $parts[] = "{$hours}h";
        }
        if ($mins > 0 || $parts === []) {
            $parts[] = "{$mins}m";
        }

        return implode(' ', $parts);
    }

    public function thresholdLabel(): string
    {
        return self::formatMinutes($this->threshold_minutes);
    }
}
