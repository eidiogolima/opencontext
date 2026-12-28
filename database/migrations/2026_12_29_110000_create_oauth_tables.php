<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('oauth_clients', function (Blueprint $table): void {
            $table->id();
            $table->string('client_id', 64)->unique();
            $table->string('name');
            $table->json('redirect_uris');
            $table->timestamps();
        });

        Schema::create('oauth_codes', function (Blueprint $table): void {
            $table->id();
            $table->string('code_hash', 64)->unique();
            $table->string('client_id', 64);
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->text('redirect_uri');
            $table->string('code_challenge', 128);
            $table->timestamp('expires_at');
            $table->timestamps();
        });

        Schema::table('api_tokens', function (Blueprint $table): void {
            $table->string('oauth_client_id', 64)->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->string('refresh_hash', 64)->nullable()->unique();
            $table->timestamp('refresh_expires_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('api_tokens', function (Blueprint $table): void {
            $table->dropUnique(['refresh_hash']);
            $table->dropColumn(['oauth_client_id', 'expires_at', 'refresh_hash', 'refresh_expires_at']);
        });

        Schema::dropIfExists('oauth_codes');
        Schema::dropIfExists('oauth_clients');
    }
};
