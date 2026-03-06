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
        Schema::create('servers', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->enum('type', ['local', 'remote'])->default('local');
            $table->string('host')->nullable();
            $table->unsignedSmallInteger('ssh_port')->nullable()->default(22);
            $table->string('ssh_user')->nullable();
            $table->text('ssh_private_key')->nullable();
            $table->string('wg_interface')->default('wg0');
            $table->unsignedSmallInteger('listen_port')->default(51820);
            $table->string('public_key')->default('');
            $table->text('private_key')->default('');
            $table->string('subnet')->default('10.8.0.0/24');
            $table->string('endpoint');
            $table->string('dns')->default('1.1.1.1');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('servers');
    }
};
