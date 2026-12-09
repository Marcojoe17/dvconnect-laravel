<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\{Schema,DB};
return new class extends Migration {
 public function up(): void {
  if (!Schema::hasColumn('reservations', 'occupant_count')) {
   Schema::table('reservations',fn(Blueprint $t)=>$t->unsignedTinyInteger('occupant_count')->default(1));
  }
  if (!Schema::hasTable('reservation_members')) Schema::create('reservation_members',function(Blueprint $t){
   $t->id();$t->foreignId('reservation_id')->constrained()->cascadeOnDelete();$t->unsignedTinyInteger('position');
   $t->string('full_name',120);$t->string('email',190);$t->string('contact_number',30);$t->string('emergency_contact',190);
   $t->foreignId('tenant_id')->nullable()->constrained('users')->restrictOnDelete();
   $t->foreignId('tenancy_id')->nullable()->unique()->constrained()->restrictOnDelete();$t->timestamps();
   $t->unique(['reservation_id','position']);$t->unique(['reservation_id','email']);
  });
  if (!Schema::hasIndex('tenant_invitations', 'tenant_invitations_reservation_id_index')) {
   Schema::table('tenant_invitations', function(Blueprint $t) {
    $t->index('reservation_id');
   });
  }
  if (Schema::hasIndex('tenant_invitations', 'tenant_invitations_reservation_id_unique')) {
   Schema::table('tenant_invitations', function(Blueprint $t) {
    $t->dropUnique(['reservation_id']);
   });
  }
  if (!Schema::hasColumn('tenant_invitations', 'reservation_member_id')) {
   Schema::table('tenant_invitations', function(Blueprint $t) {
    $t->foreignId('reservation_member_id')->nullable()->unique()->constrained('reservation_members')->cascadeOnDelete();
   });
  }
  // Preserve existing reservations, assignments and still-valid setup tokens.
  DB::table('reservations')->orderBy('id')->chunkById(100,function($records){foreach($records as $row){
   $id=DB::table('reservation_members')->insertGetId(['reservation_id'=>$row->id,'position'=>1,'full_name'=>$row->full_name,
    'email'=>strtolower($row->email),'contact_number'=>$row->contact_number,'emergency_contact'=>$row->emergency_contact,
    'tenant_id'=>$row->tenant_id,'tenancy_id'=>$row->tenancy_id,'created_at'=>$row->created_at,'updated_at'=>$row->updated_at]);
   DB::table('tenant_invitations')->where('reservation_id',$row->id)->update(['reservation_member_id'=>$id]);
  }});
 }
 public function down(): void {
  if(DB::table('reservations')->where('occupant_count','>',1)->exists()) throw new RuntimeException('Group reservations exist. Keep this migration to preserve group members and accounts.');
  Schema::table('tenant_invitations',function(Blueprint $t){$t->dropUnique(['reservation_member_id']);$t->dropConstrainedForeignId('reservation_member_id');$t->dropIndex(['reservation_id']);$t->unique('reservation_id');});
  Schema::dropIfExists('reservation_members');Schema::table('reservations',fn(Blueprint $t)=>$t->dropColumn('occupant_count'));
 }
};
