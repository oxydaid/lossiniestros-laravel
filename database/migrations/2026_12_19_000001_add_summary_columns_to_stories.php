<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The story list only needs the cover and panel count; keeping them next to the row
     * stops every list request from reading the heavy panels JSON of every story.
     */
    public function up(): void
    {
        Schema::table('stories', function (Blueprint $table): void {
            $table->string('cover_url', 500)->default('')->after('narrative');
            $table->unsignedSmallInteger('panel_count')->default(0)->after('cover_url');
        });

        DB::table('stories')->orderBy('id')->each(function (object $story): void {
            $panels = json_decode($story->panels, true);
            $panels = is_array($panels) ? $panels : [];

            DB::table('stories')->where('id', $story->id)->update([
                'cover_url' => mb_substr((string) ($panels[0]['image_url'] ?? ''), 0, 500),
                'panel_count' => count($panels),
            ]);
        });
    }

    public function down(): void
    {
        Schema::table('stories', fn (Blueprint $table) => $table->dropColumn(['cover_url', 'panel_count']));
    }
};
