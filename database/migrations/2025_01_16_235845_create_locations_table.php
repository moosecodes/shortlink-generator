<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('locations', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('ip_address')->index();
            $table->string('driver')->nullable();
            $table->string('country_name')->nullable()->index();
            $table->string('country_code')->nullable()->index();
            $table->string('region_code')->nullable();
            $table->string('region_name')->nullable();
            $table->string('city_name')->nullable()->index();
            $table->string('zip_code')->nullable()->index();
            $table->string('iso_code')->nullable()->index();
            $table->string('postal_code')->nullable()->index();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->string('metro_code')->nullable();
            $table->string('area_code')->nullable()->index();
            $table->string('timezone')->nullable()->index();
            $table->timestamps();

            // No foreign key on ip_address: unique_clicks.ip_address is not
            // unique, which PostgreSQL and MySQL 8.4 reject. Locations are
            // tied to their shortlink by a later migration instead.
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('locations');
    }
};
