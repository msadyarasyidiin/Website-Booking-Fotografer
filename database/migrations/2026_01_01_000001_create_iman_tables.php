<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->boolean('iman_admin')->default(false);
            $t->string('iman_username', 40)->nullable()->unique();
            $t->string('iman_phone', 25)->nullable();
        });
        Schema::create('iman_settings', function (Blueprint $t) {
            $t->id();
            $t->boolean('demo')->default(false);
            $t->string('whatsapp')->nullable();
        });
        Schema::create('iman_services', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('category');
            $t->unsignedInteger('price');
            $t->string('duration', 60)->default('2 jam');
            $t->string('edited_photos', 80)->default('25 foto edited');
            $t->string('turnaround', 60)->default('3–5 hari kerja');
            $t->text('description');
            $t->softDeletes();
            $t->timestamps();
        });
        Schema::create('iman_photos', function (Blueprint $t) {
            $t->id();
            $t->string('title');
            $t->string('category');
            $t->string('path');
            $t->timestamps();
        });
        Schema::create('iman_slots', function (Blueprint $t) {
            $t->id();
            $t->dateTime('starts_at')->unique();
            $t->timestamps();
        });
        Schema::create('iman_bookings', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained();
            $t->foreignId('service_id')->constrained('iman_services');
            $t->foreignId('slot_id')->constrained('iman_slots');
            $t->foreignId('active_slot_id')->nullable()->unique()->constrained('iman_slots');
            $t->string('name');
            $t->unsignedInteger('price');
            $t->string('location');
            $t->string('drive_email');
            $t->string('customer_phone', 25)->nullable();
            $t->string('brief_path')->nullable();
            $t->string('brief_name')->nullable();
            $t->text('notes')->nullable();
            $t->string('state')->index();
            $t->text('reason')->nullable();
            $t->timestamp('decision_due')->nullable();
            $t->string('document')->nullable();
            $t->unsignedInteger('reschedules')->default(0);
            $t->timestamps();
        });
        Schema::create('iman_payments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('booking_id')->constrained('iman_bookings');
            $t->string('kind');
            $t->unsignedInteger('amount');
            $t->string('state');
            $t->timestamps();
        });
        Schema::create('iman_changes', function (Blueprint $t) {
            $t->id();
            $t->foreignId('booking_id')->constrained('iman_bookings');
            $t->string('kind');
            $t->string('cause');
            $t->text('reason');
            $t->text('reply')->nullable();
            $t->foreignId('slot_id')->nullable()->constrained('iman_slots');
            $t->unsignedInteger('refund')->default(0);
            $t->string('state');
            $t->timestamps();
        });
        Schema::create('iman_booking_logs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('booking_id')->constrained('iman_bookings')->cascadeOnDelete();
            $t->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $t->string('state');
            $t->string('title');
            $t->text('note')->nullable();
            $t->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        foreach (['booking_logs', 'changes', 'payments', 'bookings', 'slots', 'photos', 'services', 'settings'] as $name) {
            Schema::dropIfExists('iman_'.$name);
        }
        Schema::table('users', function (Blueprint $t) {
            $t->dropColumn(['iman_admin', 'iman_username', 'iman_phone']);
        });
    }
};
