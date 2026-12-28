<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * PostgreSQL only: native vector column (pgvector) and full-text index.
 * Other drivers keep using the base64 embedding column.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        DB::statement('CREATE EXTENSION IF NOT EXISTS vector');
        DB::statement('ALTER TABLE context_chunks ADD COLUMN embedding_vec vector');
        DB::statement("CREATE INDEX context_chunks_content_fts ON context_chunks USING GIN (to_tsvector('simple', content))");
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        DB::statement('DROP INDEX IF EXISTS context_chunks_content_fts');
        DB::statement('ALTER TABLE context_chunks DROP COLUMN IF EXISTS embedding_vec');
    }
};
