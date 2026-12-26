<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('article_suggestions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('ticket_id');
            $table->unsignedBigInteger('question_id');
            $table->unsignedBigInteger('reply_id');
            $table->string('status');
            $table->string('title')->nullable();
            $table->text('body')->nullable();
            $table->unsignedBigInteger('article_id')->nullable();
            $table->unsignedBigInteger('reviewed_by_id')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();

            // One suggestion per reply, even if the event arrives twice.
            $table->unique(['organization_id', 'reply_id']);
            $table->index(['organization_id', 'status', 'id']);
            $table->foreign(['organization_id', 'ticket_id'])->references(['organization_id', 'id'])->on('tickets')->cascadeOnDelete();
            $table->foreign(['organization_id', 'question_id'])->references(['organization_id', 'id'])->on('ticket_messages')->cascadeOnDelete();
            $table->foreign(['organization_id', 'reply_id'])->references(['organization_id', 'id'])->on('ticket_messages')->cascadeOnDelete();
        });

        foreach (['article_id' => 'articles', 'reviewed_by_id' => 'memberships'] as $column => $target) {
            DB::statement(<<<SQL
                alter table article_suggestions
                add constraint article_suggestions_{$column}_same_organization
                foreign key (organization_id, {$column})
                references {$target} (organization_id, id)
                on delete set null ({$column})
                SQL);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('article_suggestions');
    }
};
