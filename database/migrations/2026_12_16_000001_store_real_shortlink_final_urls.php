<?php

use App\Models\Shortlink;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * final_url used to be stored as a placeholder (http://www.finalurl.com/).
     * Store each link's real destination: its target URL with metadata merged in.
     * Target URLs can be up to 2048 characters plus parameters, so the column
     * becomes text (and loses its index, which nothing queried).
     */
    public function up(): void
    {
        Schema::table('shortlinks', function (Blueprint $table) {
            $table->dropIndex(['final_url']);
        });

        Schema::table('shortlinks', function (Blueprint $table) {
            $table->text('final_url')->nullable()->change();
        });

        Shortlink::query()->with('metadatas')->chunkById(500, function ($links) {
            foreach ($links as $link) {
                $params = $link->metadatas->pluck('meta_value', 'meta_key')->all();
                $link->final_url = Shortlink::mergeQuery($link->target_url, $params);
                $link->saveQuietly();
            }
        });
    }

    public function down(): void
    {
        // The previous values were placeholders, so there is nothing to restore.
        Schema::table('shortlinks', function (Blueprint $table) {
            $table->string('final_url', 255)->nullable()->index()->change();
        });
    }
};
