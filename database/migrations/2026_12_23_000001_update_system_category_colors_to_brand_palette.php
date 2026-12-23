<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const DEFAULT_BRAND_COLOR = '#14967d';

    private const LEGACY_DEFAULT_COLOR = '#6366f1';

    /** @var array<string, string> */
    private const BRAND_SYSTEM_COLORS = [
        'Entertainment' => '#e05a54',
        'Productivity' => '#3b82c4',
        'Music' => '#c88a2e',
        'Cloud Storage' => '#1b9aaa',
        'Gaming' => '#df7a57',
        'News & Reading' => '#3d9970',
        'Health & Fitness' => '#d95370',
        'Software & Dev' => self::DEFAULT_BRAND_COLOR,
    ];

    /** @var array<string, string> */
    private const LEGACY_SYSTEM_COLORS = [
        'Entertainment' => '#ef4444',
        'Productivity' => '#3b82f6',
        'Music' => '#a855f7',
        'Cloud Storage' => '#06b6d4',
        'Gaming' => '#f97316',
        'News & Reading' => '#10b981',
        'Health & Fitness' => '#ec4899',
        'Software & Dev' => self::LEGACY_DEFAULT_COLOR,
    ];

    public function up(): void
    {
        if (! Schema::hasTable('categories')) {
            return;
        }

        Schema::table('categories', function (Blueprint $table): void {
            $table->string('color', 7)->default(self::DEFAULT_BRAND_COLOR)->change();
        });

        foreach (self::BRAND_SYSTEM_COLORS as $name => $color) {
            DB::table('categories')
                ->whereNull('user_id')
                ->where('name', $name)
                ->update(['color' => $color]);
        }

        // Remap any legacy indigo/purple default tags on existing records
        DB::table('categories')
            ->whereIn('color', [self::LEGACY_DEFAULT_COLOR, '#4f46e5', '#818cf8'])
            ->update(['color' => self::DEFAULT_BRAND_COLOR]);

        DB::table('categories')
            ->whereIn('color', ['#a855f7', '#7c3aed', '#8b5cf6', '#9333ea'])
            ->update(['color' => '#c88a2e']);
    }

    public function down(): void
    {
        if (! Schema::hasTable('categories')) {
            return;
        }

        Schema::table('categories', function (Blueprint $table): void {
            $table->string('color', 7)->default(self::LEGACY_DEFAULT_COLOR)->change();
        });

        foreach (self::LEGACY_SYSTEM_COLORS as $name => $color) {
            DB::table('categories')
                ->whereNull('user_id')
                ->where('name', $name)
                ->update(['color' => $color]);
        }
    }
};
