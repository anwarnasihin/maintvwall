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
        \Schema::table('sources', function ($table) {
            $table->dateTime('str_date')->change();
            $table->dateTime('ed_date')->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        \Schema::table('sources', function ($table) {
            $table->date('str_date')->change();
            $table->date('ed_date')->change();
        });
    }
};
