<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100); // Limit name to 100 characters
            $table->dateTime('arrival_time'); // Date and time of arrival
            $table->integer('original_priority')->default(1); // Default priority 1
            $table->integer('effective_priority')->default(1); // Default priority 1
            $table->enum('status', [
                'waiting', 
                'being_served', 
                'completed', 
                'cancelled', 
               
            ])->default('waiting'); // Predefined statuses
            $table->timestamps();
            
            // Add indexes for better performance
            $table->index('status');
            $table->index('effective_priority');
            $table->index('arrival_time');
        });
    }

    public function down()
    {
        Schema::dropIfExists('customers');
    }
};