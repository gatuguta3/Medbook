<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // First, convert existing string statuses to integers
        DB::statement("UPDATE customers SET status = '0' WHERE status = 'waiting'");
        DB::statement("UPDATE customers SET status = '1' WHERE status = 'being_served'");
        DB::statement("UPDATE customers SET status = '2' WHERE status = 'completed'");
        DB::statement("UPDATE customers SET status = '3' WHERE status = 'cancelled'");
        
        // Then change the column type to TINYINT
        DB::statement("ALTER TABLE customers MODIFY COLUMN status TINYINT NOT NULL DEFAULT 0");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Revert to string type
        DB::statement("ALTER TABLE customers MODIFY COLUMN status VARCHAR(20) NOT NULL DEFAULT 'waiting'");
        
        // Convert integers back to strings
        DB::statement("UPDATE customers SET status = 'waiting' WHERE status = '0'");
        DB::statement("UPDATE customers SET status = 'being_served' WHERE status = '1'");
        DB::statement("UPDATE customers SET status = 'completed' WHERE status = '2'");
        DB::statement("UPDATE customers SET status = 'cancelled' WHERE status = '3'");
    }
};