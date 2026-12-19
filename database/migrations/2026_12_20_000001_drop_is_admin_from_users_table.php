<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const TABLE_USERS = 'users';

    private const COLUMN_IS_ADMIN = 'is_admin';

    public function up(): void
    {
        if (Schema::hasColumn(self::TABLE_USERS, self::COLUMN_IS_ADMIN)) {
            Schema::table(self::TABLE_USERS, function (Blueprint $table): void {
                $table->dropColumn(self::COLUMN_IS_ADMIN);
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasColumn(self::TABLE_USERS, self::COLUMN_IS_ADMIN)) {
            Schema::table(self::TABLE_USERS, function (Blueprint $table): void {
                $table->boolean(self::COLUMN_IS_ADMIN)->default(false)->after('email_verified_at');
            });
        }
    }
};
