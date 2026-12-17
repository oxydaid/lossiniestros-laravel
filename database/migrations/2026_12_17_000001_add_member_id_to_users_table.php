<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * A user with a member_id is that member's own account; without one it is an admin.
     * No foreign key on purpose: a full backup restore rewrites the members table.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->unsignedBigInteger('member_id')->nullable()->unique()->after('id');
        });
    }

    public function down(): void
    {
        // Member accounts would otherwise turn into admins once the column is gone.
        DB::table('users')->whereNotNull('member_id')->delete();

        Schema::table('users', function (Blueprint $table): void {
            $table->dropUnique(['member_id']);
            $table->dropColumn('member_id');
        });
    }
};
