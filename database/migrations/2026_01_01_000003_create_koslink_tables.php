<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->string('role', 16)->default('student');
            $t->string('phone', 24)->nullable();
            $t->boolean('active')->default(true);
        });
        Schema::create('properties', function (Blueprint $t) {
            $t->id();
            $t->foreignId('owner_id')->constrained('users')->restrictOnDelete();
            $t->string('name');
            $t->string('area');
            $t->string('address');
            $t->string('type', 12);
            $t->unsignedInteger('distance');
            $t->text('description');
            $t->string('image');
            $t->string('status', 20)->default('pending')->index();
            $t->json('revision')->nullable();
            $t->string('note')->nullable();
            $t->timestamps();
        });
        Schema::create('facilities', function (Blueprint $t) {
            $t->id();
            $t->string('name')->unique();
        });
        Schema::create('facility_property', function (Blueprint $t) {
            $t->foreignId('facility_id')->constrained()->cascadeOnDelete();
            $t->foreignId('property_id')->constrained()->cascadeOnDelete();
            $t->primary(['facility_id', 'property_id']);
        });
        Schema::create('favorites', function (Blueprint $t) {
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('property_id')->constrained()->cascadeOnDelete();
            $t->primary(['user_id', 'property_id']);
        });
        Schema::create('rooms', function (Blueprint $t) {
            $t->id();
            $t->foreignId('property_id')->constrained()->cascadeOnDelete();
            $t->string('name', 64);
            $t->string('size', 36);
            $t->unsignedInteger('price');
            $t->boolean('enabled')->default(true);
            $t->unique(['property_id', 'name']);
            $t->timestamps();
        });
        Schema::create('rates', function (Blueprint $t) {
            $t->id();
            $t->unsignedTinyInteger('discount')->default(0);
            $t->unsignedTinyInteger('commission')->default(5);
        });
        Schema::create('bookings', function (Blueprint $t) {
            $t->id();
            $t->string('code')->unique();
            $t->foreignId('room_id')->constrained()->restrictOnDelete();
            $t->foreignId('user_id')->constrained()->restrictOnDelete();
            $t->date('starts_at');
            $t->date('ends_at');
            $t->unsignedTinyInteger('months');
            $t->unsignedInteger('price');
            $t->unsignedBigInteger('discount');
            $t->unsignedBigInteger('total');
            $t->unsignedBigInteger('commission');
            $t->string('status', 24)->default('pending');
            $t->string('driver', 24);
            $t->string('method')->nullable();
            $t->text('payment_url')->nullable();
            $t->timestamp('expires_at');
            $t->timestamp('paid_at')->nullable();
            $t->timestamps();
            $t->index(['room_id', 'status', 'ends_at']);
        });
        Schema::create('alerts', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('message');
            $t->string('link');
            $t->timestamp('read_at')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['alerts', 'bookings', 'rates', 'rooms', 'favorites', 'facility_property', 'facilities', 'properties'] as $table) {
            Schema::dropIfExists($table);
        }
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn(['role', 'phone', 'active']));
    }
};
