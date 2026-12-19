<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('treasury_weeks', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 60);
            $table->date('recap_on')->index();
            $table->unsignedBigInteger('target_cash')->default(0);
            $table->unsignedBigInteger('target_material')->default(0);
            $table->unsignedBigInteger('target_leather')->default(0);
            $table->timestamps();
        });

        Schema::create('treasury_deposits', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('week_id')->constrained('treasury_weeks')->cascadeOnDelete();
            // No foreign key on purpose: a backup restore rewrites members, and the books outlive a member.
            $table->unsignedBigInteger('member_id')->nullable();
            $table->string('member_name', 120);
            $table->string('member_rank', 120)->default('');
            $table->unsignedBigInteger('target_cash')->default(0);
            $table->unsignedBigInteger('target_material')->default(0);
            $table->unsignedBigInteger('target_leather')->default(0);
            $table->unsignedBigInteger('cash')->default(0);
            $table->unsignedBigInteger('material')->default(0);
            $table->unsignedBigInteger('leather')->default(0);
            $table->string('note', 255)->default('');
            $table->timestamps();

            $table->unique(['week_id', 'member_id']);
        });

        Schema::create('treasury_transactions', function (Blueprint $table): void {
            $table->id();
            $table->string('kind', 10);
            $table->string('item', 60);
            $table->string('direction', 3);
            $table->unsignedBigInteger('amount');
            $table->date('happened_on');
            $table->string('category', 60);
            $table->string('description', 255);
            $table->string('note', 255)->default('');
            $table->string('recorded_by', 120);
            $table->timestamps();

            // Newest-first pages of one ledger, without a sort.
            $table->index(['kind', 'happened_on', 'id'], 'idx_treasury_tx_list');
            // Totals are summed from this index alone.
            $table->index(['kind', 'item', 'direction', 'amount'], 'idx_treasury_tx_totals');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('treasury_transactions');
        Schema::dropIfExists('treasury_deposits');
        Schema::dropIfExists('treasury_weeks');
    }
};
