<?php

declare(strict_types=1);

use App\Enums\Inbox\Status;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inbox_messages', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('social_account_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('post_id')->nullable()->constrained()->nullOnDelete();
            $table->string('platform');
            $table->string('remote_id');
            $table->string('remote_post_id')->nullable();
            $table->string('permalink', 2048)->nullable();
            $table->text('post_excerpt')->nullable();
            $table->string('author_name')->nullable();
            $table->string('author_handle')->nullable();
            $table->string('author_avatar_url', 2048)->nullable();
            $table->text('text');
            $table->json('reply_context')->nullable();
            $table->string('intent');
            $table->string('sentiment');
            $table->string('status')->default(Status::DEFAULT->value);
            $table->timestamp('received_at');
            $table->timestamp('read_at')->nullable();
            $table->timestamp('replied_at')->nullable();
            $table->text('reply_text')->nullable();
            $table->string('reply_remote_id')->nullable();
            $table->foreignUuid('replied_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['social_account_id', 'remote_id']);
            $table->index(['workspace_id', 'status', 'received_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inbox_messages');
    }
};
