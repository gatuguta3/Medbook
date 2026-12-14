<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('service', 100);
            $table->dateTime('arrived_at'); // stored in UTC
            $table->unsignedTinyInteger('original_priority');
            $table->string('status', 20)->default('waiting')->index();
            // 1 while being served, otherwise NULL. Unique allows many NULLs but only one 1.
            $table->unsignedTinyInteger('serving_slot')->nullable()->unique();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customers');
    }
};
