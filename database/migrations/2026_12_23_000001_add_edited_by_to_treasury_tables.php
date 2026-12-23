<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Who last changed a line of the public books; null means it was never edited.
     */
    public function up(): void
    {
        foreach (['treasury_transactions', 'treasury_deposits'] as $table) {
            Schema::table($table, function (Blueprint $table): void {
                $table->string('edited_by', 120)->nullable();
            });
        }
    }

    public function down(): void
    {
        foreach (['treasury_transactions', 'treasury_deposits'] as $table) {
            Schema::table($table, fn (Blueprint $table) => $table->dropColumn('edited_by'));
        }
    }
};
