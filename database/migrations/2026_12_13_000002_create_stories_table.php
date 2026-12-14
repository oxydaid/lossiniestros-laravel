<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stories', function (Blueprint $table): void {
            $table->id();
            $table->string('title', 160);
            $table->date('story_date')->nullable()->index();
            $table->string('participants', 500)->default('');
            $table->text('narrative');
            // longText: 60 panels of 5000 characters exceed a 64 KB column.
            $table->longText('panels');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stories');
    }
};
