<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('saved_items', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('network', 32);
            $table->string('source_url', 2048);
            $table->char('url_hash', 64);
            $table->string('author_name', 200)->default('');
            $table->string('author_handle', 200)->default('');
            $table->text('text');
            $table->json('media');
            $table->timestamp('posted_at')->nullable();
            $table->string('captured_via', 32);
            $table->foreignUuid('idea_id')->nullable()->constrained('ideas')->nullOnDelete();
            $table->timestamps();

            $table->unique(['workspace_id', 'url_hash']);
            $table->index(['workspace_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('saved_items');
    }
};
