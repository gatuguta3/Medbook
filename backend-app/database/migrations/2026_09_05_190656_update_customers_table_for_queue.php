<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('customers', function (Blueprint $table) {
            // Modify priority fields to use string values
            $table->string('original_priority')->default('normal')->change();
            $table->string('effective_priority')->default('normal')->change();
            
            // Update status default
            $table->string('status')->default('waiting')->change();
        });
    }

    public function down()
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->integer('original_priority')->default(1)->change();
            $table->integer('effective_priority')->default(1)->change();
            $table->string('status')->default('waiting')->change();
        });
    }
};