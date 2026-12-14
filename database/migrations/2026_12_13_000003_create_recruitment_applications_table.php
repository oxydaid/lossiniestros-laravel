<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('recruitment_applications', function (Blueprint $table): void {
            $table->id();
            $table->string('ic_name', 80);
            $table->unsignedTinyInteger('ooc_age')->nullable();
            $table->string('discord_tag', 80);
            $table->string('active_hours', 120)->default('');
            $table->text('rp_experience');
            $table->text('reason');
            $table->string('status', 16)->default('pending');
            $table->text('admin_notes');
            $table->timestamps();

            $table->index(['status', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('recruitment_applications');
    }
};
