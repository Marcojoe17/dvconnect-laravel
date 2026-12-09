<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\{Schema,DB};
return new class extends Migration {
 public function up():void {
  if(!Schema::hasColumn('expenses','category_label'))Schema::table('expenses',fn(Blueprint $t)=>$t->string('category_label',120)->nullable());
  foreach(['security_deposit_cents','rent_advance_cents'] as $column){
   if(!Schema::hasColumn('reservations',$column))Schema::table('reservations',fn(Blueprint $t)=>$t->unsignedBigInteger($column)->nullable());
  }
  Schema::table('rooms',fn(Blueprint $t)=>$t->unsignedSmallInteger('bedroom_count')->nullable()->default(null)->change());
  Schema::table('rent_advance_credits',fn(Blueprint $t)=>$t->unsignedBigInteger('payment_id')->nullable()->change());
  if(!Schema::hasColumn('rent_advance_credits','reservation_id'))Schema::table('rent_advance_credits',fn(Blueprint $t)=>$t->foreignId('reservation_id')->nullable()->constrained()->restrictOnDelete());
  if(!Schema::hasIndex('rent_advance_credits','advance_reservation_tenancy_unique'))Schema::table('rent_advance_credits',fn(Blueprint $t)=>$t->unique(['reservation_id','tenancy_id'],'advance_reservation_tenancy_unique'));
  if(!Schema::hasTable('conversation_archives'))Schema::create('conversation_archives',function(Blueprint $t){
   $t->id();$t->foreignId('conversation_id')->constrained()->cascadeOnDelete();$t->foreignId('user_id')->constrained()->cascadeOnDelete();$t->timestamp('archived_at');
   $t->unique(['conversation_id','user_id']);
  });
 }
 public function down():void {
  throw new RuntimeException('This review update preserves billing, reservation and conversation history. Restore a verified backup rather than rolling back financial schema changes.');
 }
};
