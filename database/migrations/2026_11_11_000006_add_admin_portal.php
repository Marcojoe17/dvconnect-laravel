<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('is_admin')->default(false)->index();
        });
        Schema::table('rental_applications', function (Blueprint $table) {
            $table->timestamp('identity_verified_at')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
        });
        Schema::table('tenancies', function (Blueprint $table) {
            $table->foreignId('rental_application_id')->nullable()->unique()->constrained()->nullOnDelete();
            $table->timestamp('closed_at')->nullable();
        });
        Schema::table('announcements', function (Blueprint $table) {
            $table->json('bill_types')->nullable();
        });
        Schema::create('site_settings', function (Blueprint $table) {
            $table->id();
            $table->string('boarding_house_name', 120)->default('DVConnect');
            $table->timestamps();
        });
        Schema::create('expenses', function (Blueprint $table) {
            $table->id();
            $table->string('type');
            $table->date('billing_month');
            $table->date('incurred_on');
            $table->string('description', 190);
            $table->unsignedBigInteger('amount_cents');
            $table->text('note')->nullable();
            $table->timestamps();
        });
        Schema::create('inquiry_replies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('inquiry_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->text('body');
            $table->timestamp('emailed_at')->nullable();
            $table->timestamps();
        });
        Schema::create('admin_notifications', function (Blueprint $table) {
            $table->id();
            $table->string('title', 190);
            $table->text('body');
            $table->string('route_name')->nullable();
            $table->unsignedBigInteger('record_id')->nullable();
            $table->timestamps();
        });
        // Read state belongs to each admin, not to the shared notification record.
        Schema::create('admin_notification_reads', function (Blueprint $table) {
            $table->foreignId('admin_notification_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->timestamp('read_at');
            $table->primary(['admin_notification_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('admin_notification_reads');
        Schema::dropIfExists('admin_notifications');
        Schema::dropIfExists('inquiry_replies');
        Schema::dropIfExists('expenses');
        Schema::dropIfExists('site_settings');
        Schema::table('announcements', fn (Blueprint $table) => $table->dropColumn('bill_types'));
        Schema::table('tenancies', function (Blueprint $table) {
            $table->dropUnique(['rental_application_id']);
            $table->dropConstrainedForeignId('rental_application_id');
            $table->dropColumn('closed_at');
        });
        Schema::table('rental_applications', function (Blueprint $table) {
            $table->dropConstrainedForeignId('reviewed_by');
            $table->dropColumn(['identity_verified_at', 'reviewed_at']);
        });
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['is_admin']);
            $table->dropColumn('is_admin');
        });
    }
};
