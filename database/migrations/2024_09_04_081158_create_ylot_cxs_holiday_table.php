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
        Schema::create('ylot_cxs_holiday', function (Blueprint $table) {
            $table->increments('holiday_id')->primary();
            $table->dateTime('holiday_date');
            $table->string('holiday_name');
            $table->enum('observed_flag',['Y','N']);
            $table->enum('paid_flag',['Y','N']);
            $table->bigInteger('holiday_year');
            $table->bigInteger('company_id');
            $table->string('created_by');
            $table->string('last_updated_by')->nullable();
            $table->dateTime('creation_date')->nullable();
            $table->dateTime('last_update_date')->nullable();
            $table->string('created_timezone');
            $table->string('updated_timezone')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ylot_cxs_holiday');
    }
};
