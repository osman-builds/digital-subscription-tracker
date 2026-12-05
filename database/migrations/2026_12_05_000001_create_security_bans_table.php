<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('security_bans', function (Blueprint $table): void {
            $table->id();
            $table->string('type', 16);
            $table->string('identifier_hash', 64);
            $table->string('identifier_label', 120)->nullable();
            $table->string('reason', 255);
            $table->unsignedInteger('offense_count')->default(1);
            $table->boolean('is_permanent')->default(true);
            $table->timestamp('banned_until')->nullable();
            $table->unsignedBigInteger('user_id')->nullable()->index();
            $table->string('last_seen_ip', 45)->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();

            $table->unique(['type', 'identifier_hash']);
            $table->index(['is_permanent', 'banned_until']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('security_bans');
    }
};
