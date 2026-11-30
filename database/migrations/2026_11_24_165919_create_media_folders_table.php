<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('media_folders', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('workspace_id')->constrained()->cascadeOnDelete();
            $table->string('name', 80);
            $table->timestamps();

            $table->index(['workspace_id', 'name']);
        });

        Schema::table('medias', function (Blueprint $table): void {
            $table->foreignUuid('media_folder_id')->nullable()->after('rss_feed_item_id')->constrained('media_folders')->nullOnDelete();
            $table->timestamp('favorited_at')->nullable()->after('media_folder_id');
        });
    }

    public function down(): void
    {
        Schema::table('medias', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('media_folder_id');
            $table->dropColumn('favorited_at');
        });

        Schema::dropIfExists('media_folders');
    }
};
