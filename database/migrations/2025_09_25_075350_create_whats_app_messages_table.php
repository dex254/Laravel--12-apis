<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('whats_app_messages', function (Blueprint $table) {
            $table->id();
            $table->string('to');               // recipient phone number
            $table->text('message');            // message body
            $table->string('status')->nullable(); // e.g. 'sent', 'failed'
            $table->longText('response')->nullable(); // store raw API response
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('whats_app_messages');
    }
};
