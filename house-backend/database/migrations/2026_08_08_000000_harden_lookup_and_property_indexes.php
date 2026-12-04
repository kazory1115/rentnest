<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** @var array<int, string> */
    private const LOOKUP_TABLES = [
        'features',
        'furniture',
        'amenities',
        'living_conveniences',
        'transportation_options',
    ];

    public function up(): void
    {
        // Normalize legacy rows before UserRole enum casting is enabled.
        DB::table('users')->where('role', 'user')->update(['role' => 'seeker']);

        Schema::table('users', function (Blueprint $table): void {
            $table->string('role')->default('seeker')->comment('角色 (seeker/owner/admin)')->change();
        });

        foreach (self::LOOKUP_TABLES as $tableName) {
            Schema::table($tableName, function (Blueprint $table): void {
                $table->unique('name');
            });
        }

        Schema::table('properties', function (Blueprint $table): void {
            $table->index(['city', 'district'], 'properties_location_index');
            $table->index(['category_id', 'type_id', 'created_at'], 'properties_catalog_created_index');
            $table->index('price');
            $table->index('view_count');
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->string('role')->default('user')->comment('角色 (user/admin)')->change();
        });

        Schema::table('properties', function (Blueprint $table): void {
            $table->dropIndex('properties_location_index');
            $table->dropIndex('properties_catalog_created_index');
            $table->dropIndex(['price']);
            $table->dropIndex(['view_count']);
            $table->dropIndex(['created_at']);
        });

        foreach (self::LOOKUP_TABLES as $tableName) {
            Schema::table($tableName, function (Blueprint $table): void {
                $table->dropUnique(['name']);
            });
        }
    }
};
