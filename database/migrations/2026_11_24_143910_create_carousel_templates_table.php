<?php

declare(strict_types=1);

use App\Enums\Carousel\Layout;
use App\Enums\Carousel\Size;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('carousel_templates', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name', 80);
            $table->string('layout')->default(Layout::DEFAULT->value);
            $table->string('size')->default(Size::DEFAULT->value);
            $table->json('theme');
            $table->timestamps();

            $table->index(['workspace_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('carousel_templates');
    }
};
