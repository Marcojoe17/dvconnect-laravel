<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\{Schema, DB};
return new class extends Migration {
 public function up(): void {
  foreach (['rental_cents','advance_cents'] as $column) {
   if (!Schema::hasColumn('bills',$column)) Schema::table('bills',fn(Blueprint $t) => $t->unsignedBigInteger($column)->nullable());
  }
  if (!Schema::hasColumn('bills','billing_details')) Schema::table('bills',fn(Blueprint $t) => $t->json('billing_details')->nullable());
  if (!Schema::hasColumn('bills','monthly_key')) Schema::table('bills',fn(Blueprint $t) => $t->string('monthly_key',80)->nullable());
  if (!Schema::hasIndex('bills','bills_monthly_key_unique')) Schema::table('bills',fn(Blueprint $t) => $t->unique('monthly_key'));
  if (!Schema::hasColumn('unit_utility_charges','billing_readings')) Schema::table('unit_utility_charges',fn(Blueprint $t) => $t->json('billing_readings')->nullable());
  if (!Schema::hasTable('rent_advance_credits')) Schema::create('rent_advance_credits',function(Blueprint $t) {
   $t->id();$t->foreignId('tenancy_id')->constrained()->restrictOnDelete();
   $t->foreignId('payment_id')->unique()->constrained()->restrictOnDelete();
   $t->uuid('request_key')->unique();$t->unsignedBigInteger('amount_cents');$t->unsignedBigInteger('remaining_cents');
   $t->foreignId('created_by')->constrained('users')->restrictOnDelete();$t->timestamps();
  });
  if (!Schema::hasTable('rent_advance_uses')) Schema::create('rent_advance_uses',function(Blueprint $t) {
   $t->id();$t->foreignId('rent_advance_credit_id')->constrained()->restrictOnDelete();
   $t->foreignId('bill_id')->constrained()->restrictOnDelete();$t->unsignedBigInteger('amount_cents');$t->timestamps();
   $t->unique(['rent_advance_credit_id','bill_id'],'rent_advance_credit_bill_unique');
  });
 }
 public function down(): void {
  if (DB::table('rent_advance_credits')->exists() || DB::table('bills')->whereNotNull('monthly_key')->exists()) {
   throw new RuntimeException('Combined bills or rent advances exist. Keep this migration to preserve financial history.');
  }
  Schema::dropIfExists('rent_advance_uses');Schema::dropIfExists('rent_advance_credits');
  Schema::table('bills',function(Blueprint $t){$t->dropUnique('bills_monthly_key_unique');$t->dropColumn(['rental_cents','advance_cents','billing_details','monthly_key']);});
  Schema::table('unit_utility_charges',fn(Blueprint $t)=>$t->dropColumn('billing_readings'));
 }
};
