<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('members', function (Blueprint $table): void {
            $table->id();
            $table->string('ic_name', 120);
            $table->string('avatar_url', 500);
            $table->string('division', 120);
            $table->string('rank', 120);
            $table->text('bio')->nullable();
            $table->boolean('is_high_command')->default(false);
            $table->unsignedInteger('display_order')->default(100);
            $table->string('status', 20)->default('Active');
            $table->timestamps();

            $table->index(['display_order', 'id'], 'idx_members_order');
            $table->index(['is_high_command', 'display_order', 'id'], 'idx_members_hc');
            $table->index(['division', 'status'], 'idx_members_div_status');
            $table->index('rank', 'idx_members_rank');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('members');
    }
};
