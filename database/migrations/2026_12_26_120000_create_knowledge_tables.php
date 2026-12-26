<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::ensureVectorExtensionExists();

        Schema::create('articles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->text('body');
            $table->boolean('is_published')->default(false);
            $table->string('content_hash', 64);
            $table->timestamp('indexed_at')->nullable();
            $table->timestamps();

            $table->unique(['organization_id', 'id']);
        });

        Schema::create('article_chunks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('article_id');
            $table->unsignedInteger('position');
            $table->text('content');
            // No vector index on purpose. It would search all companies first and
            // filter afterwards, which can miss results. Comparing one company's
            // chunks directly is exact, and fast at this size.
            $table->vector('embedding', dimensions: 768);
            $table->timestamp('created_at');

            $table->unique(['organization_id', 'article_id', 'position']);
            $table->foreign(['organization_id', 'article_id'])->references(['organization_id', 'id'])->on('articles')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('article_chunks');
        Schema::dropIfExists('articles');
    }
};
