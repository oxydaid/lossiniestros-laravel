<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('leave_requests', function (Blueprint $table): void {
            $table->id();
            // No foreign key: the notice stays readable after the member is removed.
            $table->unsignedBigInteger('member_id')->nullable();
            $table->string('member_name', 120);
            $table->date('starts_on');
            $table->date('ends_on')->index();
            $table->text('reason');
            $table->string('proof_url', 500)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('leave_requests');
    }
};
