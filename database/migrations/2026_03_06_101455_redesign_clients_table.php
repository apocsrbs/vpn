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
        Schema::dropIfExists('ips');
        Schema::dropIfExists('clients');

        Schema::create('clients', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('server_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('public_key')->unique();
            $table->text('private_key');
            $table->text('preshared_key');
            $table->string('ip_address');
            $table->string('dns')->nullable();
            $table->enum('firewall_profile', ['isolated', 'full_access', 'management'])->default('isolated');
            $table->text('notes')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamp('last_handshake_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('clients');
    }
};
