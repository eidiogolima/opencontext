<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('context_nodes', function (Blueprint $table): void {
            $table->string('index_status', 16)->nullable()->after('size');
            $table->string('index_error')->nullable()->after('index_status');
            $table->string('index_hash', 40)->nullable()->after('index_error');
            $table->timestamp('indexed_at')->nullable()->after('index_hash');
        });

        Schema::create('context_chunks', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('context_base_id')->constrained()->cascadeOnDelete();
            $table->foreignId('context_node_id')->constrained('context_nodes')->cascadeOnDelete();
            $table->unsignedInteger('position');
            $table->string('heading')->nullable();
            $table->text('content');
            $table->mediumText('embedding')->nullable();
            $table->timestamps();

            $table->index(['context_node_id', 'position']);
            $table->index('context_base_id');
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE context_chunks ADD FULLTEXT context_chunks_content_fulltext (content)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('context_chunks');

        Schema::table('context_nodes', function (Blueprint $table): void {
            $table->dropColumn(['index_status', 'index_error', 'index_hash', 'indexed_at']);
        });
    }
};
