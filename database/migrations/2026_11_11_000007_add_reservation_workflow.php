<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::table('site_settings', function (Blueprint $t) {
            $t->string('gcash_number', 30)->nullable();
            $t->string('gcash_name', 120)->nullable();
            $t->unsignedBigInteger('downpayment_cents')->nullable();
        });
        Schema::table('rooms', function (Blueprint $t) {
            $t->unsignedSmallInteger('bedroom_count')->default(1);
            $t->json('photos')->nullable();
        });
        Schema::table('users', fn (Blueprint $t) => $t->boolean('account_setup_pending')->default(false));
        Schema::create('reservations', function (Blueprint $t) {
            $t->id(); $t->uuid('public_id')->unique();
            $t->foreignId('room_id')->constrained()->restrictOnDelete();
            $t->string('full_name',120); $t->string('email',190); $t->string('contact_number',30);
            $t->string('emergency_contact',190); $t->date('move_in_date'); $t->text('message')->nullable();
            $t->unsignedBigInteger('downpayment_cents'); $t->string('status')->default('pending')->index();
            $t->string('payment_method')->nullable(); $t->string('reference_number',100)->nullable();
            $t->string('proof_path')->nullable(); $t->string('gcash_number',30)->nullable();
            $t->timestamp('submitted_at')->nullable(); $t->timestamp('confirmed_at')->nullable();
            $t->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $t->foreignId('tenant_id')->nullable()->constrained('users')->restrictOnDelete();
            $t->foreignId('tenancy_id')->nullable()->unique()->constrained()->restrictOnDelete();
            $t->timestamps();
        });
        Schema::create('tenant_invitations', function (Blueprint $t) {
            $t->id(); $t->foreignId('reservation_id')->unique()->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('token_hash',64)->unique(); $t->timestamp('expires_at');
            $t->timestamp('sent_at')->nullable(); $t->timestamp('used_at')->nullable(); $t->timestamps();
        });
        Schema::create('conversations', function (Blueprint $t) {
            $t->id(); $t->uuid('public_id')->unique();
            $t->foreignId('room_id')->nullable()->constrained()->nullOnDelete();
            $t->string('guest_name',120); $t->string('guest_email',190); $t->timestamps();
        });
        Schema::create('conversation_messages', function (Blueprint $t) {
            $t->id(); $t->foreignId('conversation_id')->constrained()->cascadeOnDelete();
            $t->boolean('from_owner')->default(false); $t->text('body'); $t->timestamps();
        });
    }
    public function down(): void {
        foreach (['conversation_messages','conversations','tenant_invitations','reservations'] as $table) Schema::dropIfExists($table);
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn('account_setup_pending'));
        Schema::table('rooms', fn (Blueprint $t) => $t->dropColumn(['bedroom_count','photos']));
        Schema::table('site_settings', fn (Blueprint $t) => $t->dropColumn(['gcash_number','gcash_name','downpayment_cents']));
    }
};
