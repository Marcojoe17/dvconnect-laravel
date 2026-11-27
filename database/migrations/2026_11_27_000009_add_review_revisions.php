<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\{Schema,DB};
return new class extends Migration {
 public function up():void {
  Schema::table('rooms',fn(Blueprint $t)=>$t->unsignedInteger('unit_number')->nullable()->unique());
  $used=[];
  foreach(DB::table('rooms')->orderBy('id')->get(['id','name']) as $unit){
   if(preg_match('/^(?:room|unit)?\s*([0-9]{1,6})$/i',trim($unit->name),$m)&&($number=(int)$m[1])>0&&!isset($used[$number])){
    DB::table('rooms')->where('id',$unit->id)->update(['unit_number'=>$number]);$used[$number]=true;
   }
  }
  Schema::create('unit_utility_charges',function(Blueprint $t){
   $t->id();$t->foreignId('room_id')->constrained()->restrictOnDelete();$t->date('period');$t->date('due_date');
   $t->unsignedBigInteger('water_cents');$t->unsignedBigInteger('electricity_cents');$t->unsignedBigInteger('total_cents');
   $t->unsignedInteger('tenant_count');$t->foreignId('created_by')->constrained('users')->restrictOnDelete();$t->timestamps();$t->unique(['room_id','period']);
  });
  Schema::table('bills',function(Blueprint $t){$t->foreignId('unit_utility_charge_id')->nullable()->constrained()->restrictOnDelete();$t->unsignedBigInteger('water_cents')->nullable();$t->unsignedBigInteger('electricity_cents')->nullable();$t->unique(['unit_utility_charge_id','tenancy_id'],'bill_utility_tenancy_unique');});
  Schema::table('expenses',function(Blueprint $t){$t->unsignedBigInteger('water_cents')->nullable();$t->unsignedBigInteger('electricity_cents')->nullable();});
  Schema::table('reservations',fn(Blueprint $t)=>$t->text('coverage_note')->nullable());
  Schema::table('conversations',function(Blueprint $t){$t->string('guest_email')->nullable()->change();$t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();});
 }
 public function down():void {
  Schema::table('conversations',fn(Blueprint $t)=>$t->dropConstrainedForeignId('user_id'));
  Schema::table('reservations',fn(Blueprint $t)=>$t->dropColumn('coverage_note'));
  Schema::table('expenses',fn(Blueprint $t)=>$t->dropColumn(['water_cents','electricity_cents']));
  Schema::table('bills',function(Blueprint $t){$t->dropUnique('bill_utility_tenancy_unique');$t->dropConstrainedForeignId('unit_utility_charge_id');$t->dropColumn(['water_cents','electricity_cents']);});
  Schema::dropIfExists('unit_utility_charges');Schema::table('rooms',function(Blueprint $t){$t->dropUnique(['unit_number']);$t->dropColumn('unit_number');});
 }
};
