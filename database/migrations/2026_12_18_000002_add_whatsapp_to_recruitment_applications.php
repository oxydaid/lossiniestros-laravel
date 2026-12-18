<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Applicant's OOC WhatsApp number, digits only with country code (628…), for the group invite.
        Schema::table('recruitment_applications', function (Blueprint $table): void {
            $table->string('whatsapp', 20)->default('')->after('discord_tag');
        });
    }

    public function down(): void
    {
        Schema::table('recruitment_applications', function (Blueprint $table): void {
            $table->dropColumn('whatsapp');
        });
    }
};
