<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('context_nodes', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('context_base_id')->constrained()->cascadeOnDelete();
            $table->foreignId('parent_id')->nullable()->constrained('context_nodes')->cascadeOnDelete();
            $table->string('type', 16);
            $table->string('name');
            $table->json('content')->nullable();
            $table->string('path')->nullable();
            $table->string('mime_type')->nullable();
            $table->unsignedBigInteger('size')->nullable();
            $table->timestamps();

            $table->index(['context_base_id', 'parent_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('context_nodes');
    }
};
