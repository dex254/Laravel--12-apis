<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('chat_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('api')->onDelete('cascade'); // links to your API users table
            $table->text('user_prompt');
            $table->text('ai_response')->nullable();
            $table->string('model')->nullable();
            $table->integer('tokens_used')->nullable();
            $table->json('raw_response')->nullable();
            $table->string('status')->default('pending');
             $table->string('file_path')->nullable();
    $table->string('audio_path')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('chat_messages');
    }
};
