<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Promotion-only tagging: whether this promotion is subject to internal
     * hiring (checked) or normal/otherwise (unchecked). Set once by the
     * Requestor at request time, read-only everywhere after — see
     * App\Livewire\Requestor\Form and x-pan.request-details. Meaningless for
     * every other action type; stays false there.
     */
    public function up(): void
    {
        Schema::table('pan_requests', function (Blueprint $table) {
            $table->boolean('subject_to_internal_hiring')->default(false)->after('action_type');
        });
    }

    public function down(): void
    {
        Schema::table('pan_requests', function (Blueprint $table) {
            $table->dropColumn('subject_to_internal_hiring');
        });
    }
};
