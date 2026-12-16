<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * - Locations belong to a shortlink (and its owner) instead of being
     *   linked to unique_clicks by a non-unique ip_address foreign key.
     * - Guest links have no owner, so user_id is nullable.
     * - Referrers, user agents and target URLs can exceed 255 characters.
     */
    public function up(): void
    {
        $hasIpForeignKey = collect(Schema::getForeignKeys('locations'))
            ->contains(fn ($fk) => $fk['columns'] === ['ip_address']);

        Schema::table('locations', function (Blueprint $table) use ($hasIpForeignKey) {
            if ($hasIpForeignKey) {
                $table->dropForeign(['ip_address']);
            }

            $table->uuid('shortlink_id')->nullable()->after('id');
            $table->foreign('shortlink_id')
                ->references('id')
                ->on('shortlinks')
                ->cascadeOnDelete();

            $table->unsignedBigInteger('user_id')->nullable()->change();
        });

        Schema::table('shortlinks', function (Blueprint $table) {
            $table->unsignedBigInteger('user_id')->nullable()->change();
            $table->dropIndex(['target_url']);
        });

        Schema::table('shortlinks', function (Blueprint $table) {
            $table->string('target_url', 2048)->change();
        });

        Schema::table('unique_clicks', function (Blueprint $table) {
            $table->dropIndex(['referrer']);
            $table->dropIndex(['user_agent']);
        });

        Schema::table('unique_clicks', function (Blueprint $table) {
            $table->text('referrer')->nullable()->change();
            $table->text('user_agent')->nullable()->change();
        });

        Schema::table('clicks_over_times', function (Blueprint $table) {
            $table->text('referrer')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('clicks_over_times', function (Blueprint $table) {
            $table->string('referrer')->nullable()->change();
        });

        Schema::table('unique_clicks', function (Blueprint $table) {
            $table->string('referrer')->nullable()->index()->change();
            $table->string('user_agent')->nullable()->index()->change();
        });

        Schema::table('shortlinks', function (Blueprint $table) {
            $table->string('target_url')->index()->change();
        });

        Schema::table('locations', function (Blueprint $table) {
            $table->dropForeign(['shortlink_id']);
            $table->dropColumn('shortlink_id');
        });

        // user_id columns stay nullable: guest links may exist with no owner.
    }
};
