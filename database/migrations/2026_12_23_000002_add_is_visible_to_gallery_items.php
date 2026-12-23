<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Hidden photos stay in the admin panel but leave the public gallery.
     */
    public function up(): void
    {
        Schema::table('gallery_items', function (Blueprint $table): void {
            $table->boolean('is_visible')->default(true)->after('taken_at');
        });
    }

    public function down(): void
    {
        Schema::table('gallery_items', function (Blueprint $table): void {
            $table->dropColumn('is_visible');
        });
    }
};
