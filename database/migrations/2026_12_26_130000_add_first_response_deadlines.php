<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ticket_settings', function (Blueprint $table) {
            // Null means the company has no target.
            $table->unsignedInteger('first_response_minutes')->nullable()->default(120);
        });

        Schema::table('tickets', function (Blueprint $table) {
            $table->timestamp('first_response_due_at')->nullable();
            $table->timestamp('first_responded_at')->nullable();
            $table->timestamp('escalated_at')->nullable();
        });

        // The scheduler looks for these every minute, so keep only the relevant rows in the index.
        DB::statement(<<<'SQL'
            create index tickets_awaiting_first_response
            on tickets (first_response_due_at)
            where first_responded_at is null and escalated_at is null
            SQL);
    }

    public function down(): void
    {
        DB::statement('drop index if exists tickets_awaiting_first_response');

        Schema::table('tickets', fn (Blueprint $table) => $table->dropColumn(['first_response_due_at', 'first_responded_at', 'escalated_at']));
        Schema::table('ticket_settings', fn (Blueprint $table) => $table->dropColumn('first_response_minutes'));
    }
};
