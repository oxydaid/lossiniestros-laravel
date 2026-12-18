<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Matches Story::newest() (story_date desc, id desc), so the list needs no sort step.
        Schema::table('stories', function (Blueprint $table): void {
            $table->index(['story_date', 'id'], 'idx_stories_newest');
        });

        // Gallery filter by category, newest first.
        Schema::table('gallery_items', function (Blueprint $table): void {
            $table->index(['category', 'id'], 'idx_gallery_category_id');
        });

        // User management lists and gates by role.
        Schema::table('users', function (Blueprint $table): void {
            $table->index(['role', 'member_id'], 'idx_users_role_member');
        });
    }

    public function down(): void
    {
        Schema::table('stories', fn (Blueprint $table) => $table->dropIndex('idx_stories_newest'));
        Schema::table('gallery_items', fn (Blueprint $table) => $table->dropIndex('idx_gallery_category_id'));
        Schema::table('users', fn (Blueprint $table) => $table->dropIndex('idx_users_role_member'));
    }
};
