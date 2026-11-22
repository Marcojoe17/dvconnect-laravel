<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('emergency_contact', 190)->nullable();
        });
        Schema::create('tenancies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('room_id')->constrained()->restrictOnDelete();
            $table->date('move_in_date');
            $table->date('end_date')->nullable();
            $table->unsignedBigInteger('monthly_rent_cents');
            $table->timestamps();
            $table->index(['user_id', 'end_date']);
        });
        Schema::create('bills', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenancy_id')->constrained()->cascadeOnDelete();
            $table->string('type')->default('rent');
            $table->string('title');
            $table->date('period');
            $table->date('due_date');
            $table->unsignedBigInteger('amount_cents');
            $table->timestamps();
            $table->index(['tenancy_id', 'due_date']);
        });
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bill_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('amount_cents');
            $table->string('method');
            $table->string('reference_number', 100)->nullable();
            $table->date('paid_on');
            $table->string('proof_path')->nullable();
            $table->text('note')->nullable();
            $table->string('status')->default('pending');
            // Only one submission may await review for a bill, even on concurrent requests.
            $table->unsignedBigInteger('pending_bill_id')->nullable()->unique();
            $table->timestamps();
        });
        Schema::create('maintenance_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenancy_id')->constrained()->cascadeOnDelete();
            $table->string('issue_type', 80);
            $table->string('subject', 190);
            $table->text('description');
            $table->string('photo_path')->nullable();
            $table->string('status')->default('pending');
            $table->date('resolved_on')->nullable();
            $table->timestamps();
        });
        Schema::create('announcements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('room_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('title', 190);
            $table->text('body');
            $table->timestamp('published_at');
            $table->timestamps();
        });
        Schema::create('tenant_notifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('title', 190);
            $table->text('body');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['tenant_notifications', 'announcements', 'maintenance_requests', 'payments', 'bills', 'tenancies'] as $table) {
            Schema::dropIfExists($table);
        }
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('emergency_contact'));
    }
};
