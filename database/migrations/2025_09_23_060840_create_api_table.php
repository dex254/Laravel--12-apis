<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('api', function (Blueprint $table) {
            $table->id();

            $table->string('name')->nullable();
            $table->string('email')->unique();            // required
            $table->string('phone')->nullable();
            $table->string('password');                  // required
            $table->string('status')->nullable();
            $table->timestamp('login_time')->nullable();
            $table->timestamp('logout_time')->nullable();
            $table->string('profile')->nullable();       // path to profile pic or URL
            $table->text('activity')->nullable();
            $table->string('key')->nullable();
            $table->string('temporary_password_token')->nullable();
             $table->string('google_id')->nullable();
            $table->rememberToken();

            $table->timestamps(); // created_at & updated_at
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('api');
    }
};
