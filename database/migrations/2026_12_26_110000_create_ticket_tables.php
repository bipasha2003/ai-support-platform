<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Links between company-owned tables include organization_id, so the
 * database refuses to connect records from two companies.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ticket_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('assignment_mode');
            $table->timestamps();
        });

        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->string('email');
            $table->string('name')->nullable();
            $table->timestamps();

            $table->unique(['organization_id', 'email']);
            $table->unique(['organization_id', 'id']);
        });

        Schema::create('tickets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('customer_id');
            $table->unsignedBigInteger('assigned_membership_id')->nullable();
            $table->unsignedInteger('number');
            $table->string('subject');
            $table->string('status');
            $table->string('priority');
            $table->timestamp('last_message_at');
            $table->timestamps();

            $table->unique(['organization_id', 'number']);
            $table->unique(['organization_id', 'id']);
            $table->index(['organization_id', 'status', 'last_message_at']);
            $table->index(['organization_id', 'customer_id']);
            $table->index(['organization_id', 'assigned_membership_id']);
            $table->foreign(['organization_id', 'customer_id'])->references(['organization_id', 'id'])->on('customers')->cascadeOnDelete();
        });

        Schema::create('ticket_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('ticket_id');
            $table->string('author_type');
            $table->string('author_name');
            $table->unsignedBigInteger('membership_id')->nullable();
            $table->text('body');
            $table->timestamp('created_at');

            $table->index(['organization_id', 'ticket_id', 'id']);
            $table->foreign(['organization_id', 'ticket_id'])->references(['organization_id', 'id'])->on('tickets')->cascadeOnDelete();
        });

        Schema::create('ticket_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('ticket_id');
            $table->string('type');
            $table->string('actor_name')->nullable();
            $table->jsonb('data');
            $table->timestamp('created_at');

            $table->index(['organization_id', 'ticket_id', 'id']);
            $table->foreign(['organization_id', 'ticket_id'])->references(['organization_id', 'id'])->on('tickets')->cascadeOnDelete();
        });

        // When someone leaves the team, their tickets become unassigned and their messages stay.
        foreach (['tickets' => 'assigned_membership_id', 'ticket_messages' => 'membership_id'] as $table => $column) {
            DB::statement(<<<SQL
                alter table {$table}
                add constraint {$table}_membership_same_organization
                foreign key (organization_id, {$column})
                references memberships (organization_id, id)
                on delete set null ({$column})
                SQL);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('ticket_events');
        Schema::dropIfExists('ticket_messages');
        Schema::dropIfExists('tickets');
        Schema::dropIfExists('customers');
        Schema::dropIfExists('ticket_settings');
    }
};
