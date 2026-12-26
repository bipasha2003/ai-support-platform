<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ticket_messages', fn (Blueprint $table) => $table->unique(['organization_id', 'id']));

        Schema::create('ai_drafts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('ticket_id');
            $table->unsignedBigInteger('message_id');
            $table->string('status');
            $table->text('body')->nullable();
            $table->string('provider')->nullable();
            $table->string('model')->nullable();
            $table->unsignedInteger('input_tokens')->default(0);
            $table->unsignedInteger('output_tokens')->default(0);
            $table->unsignedBigInteger('reviewed_by_id')->nullable();
            $table->boolean('was_edited')->default(false);
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();

            // One draft per customer message, even if the event arrives twice.
            $table->unique(['organization_id', 'message_id']);
            $table->unique(['organization_id', 'id']);
            $table->index(['organization_id', 'ticket_id', 'id']);
            $table->foreign(['organization_id', 'ticket_id'])->references(['organization_id', 'id'])->on('tickets')->cascadeOnDelete();
            $table->foreign(['organization_id', 'message_id'])->references(['organization_id', 'id'])->on('ticket_messages')->cascadeOnDelete();
        });

        Schema::create('ai_draft_sources', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('ai_draft_id');
            $table->unsignedBigInteger('article_id')->nullable();
            // Copied, so later edits to the article do not change what the draft was based on.
            $table->string('title');
            $table->text('excerpt');
            $table->float('similarity');
            $table->timestamp('created_at');

            $table->foreign(['organization_id', 'ai_draft_id'])->references(['organization_id', 'id'])->on('ai_drafts')->cascadeOnDelete();
        });

        DB::statement(<<<'SQL'
            alter table ai_drafts
            add constraint ai_drafts_reviewer_same_organization
            foreign key (organization_id, reviewed_by_id)
            references memberships (organization_id, id)
            on delete set null (reviewed_by_id)
            SQL);

        DB::statement(<<<'SQL'
            alter table ai_draft_sources
            add constraint ai_draft_sources_article_same_organization
            foreign key (organization_id, article_id)
            references articles (organization_id, id)
            on delete set null (article_id)
            SQL);
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_draft_sources');
        Schema::dropIfExists('ai_drafts');
        Schema::table('ticket_messages', fn (Blueprint $table) => $table->dropUnique(['organization_id', 'id']));
    }
};
