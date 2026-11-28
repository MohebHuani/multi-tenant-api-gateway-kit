<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tenants', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->string('plan', 32)->default('standard');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('tenant_user_permissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->unsignedBigInteger('user_id')->index();
            $table->string('permission', 64);
            $table->timestamps();
            $table->unique(['tenant_id', 'user_id', 'permission']);
        });

        Schema::create('tenant_resources', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->string('title', 160);
            $table->string('status', 32)->default('active');
            $table->timestamps();
            $table->index(['tenant_id', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tenant_resources');
        Schema::dropIfExists('tenant_user_permissions');
        Schema::dropIfExists('tenants');
    }
};
