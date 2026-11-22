<?php
// Option 2: fresh tenant/reservation/payment data, preserving owners and unit listings.
// Put beside artisan. Preview: php reset-dvconnect.php
// Apply: php reset-dvconnect.php --fresh-start
if (PHP_SAPI !== 'cli') { http_response_code(403); exit('Run this file from PowerShell inside dvconnect-app.'); }
$root=getcwd();
if (!is_file($root.'/artisan') || !is_file($root.'/vendor/autoload.php') || !is_file($root.'/bootstrap/app.php')) {
    fwrite(STDERR,"Put reset-dvconnect.php inside dvconnect-app, beside artisan, and run it from that folder.\n");exit(1);
}
require $root.'/vendor/autoload.php';
use Illuminate\Support\Facades\{DB,Schema,Storage};
try {
    $app=require $root.'/bootstrap/app.php';
    $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
    if(DB::connection()->getDriverName()!=='sqlite') throw new RuntimeException('This backup-enabled reset supports your SQLite setup only. No data changed.');
    if(!Schema::hasTable('users') || !Schema::hasColumn('users','is_admin') || !Schema::hasTable('rooms')) throw new RuntimeException('The expected DVConnect tables were not found.');
    $owners=DB::table('users')->where('is_admin',true)->orderBy('id')->get()->toJson();
    if(DB::table('users')->where('is_admin',true)->count()===0) throw new RuntimeException('No owner/admin account exists. Reset stopped to preserve access.');
    $tables=['tenant_invitations','reservation_members','reservations','rental_applications','payments','bills','maintenance_requests','tenancies'];
    echo "FRESH START: removes tenant accounts, reservations, payments, bills, assignments and related maintenance records.\n";
    echo "KEEPS: owner/admin accounts and passwords, unit listings/photos, GCash/settings, announcements, expenses, inquiries and conversations.\n";
    echo 'Tenant accounts to remove: '.DB::table('users')->where('is_admin',false)->count()."\n";
    foreach($tables as $table) if(Schema::hasTable($table)) echo $table.': '.DB::table($table)->count()." record(s)\n";
    echo 'Units to make Available: '.DB::table('rooms')->count()."\n";
    if(!in_array('--fresh-start',$argv,true)) { echo "Preview only. Nothing changed. To apply the selected reset, run: php reset-dvconnect.php --fresh-start\n";exit(0); }
    $pdo=DB::connection()->getPdo();$pdo->exec('PRAGMA foreign_keys = ON');
    if((int)$pdo->query('PRAGMA foreign_keys')->fetchColumn()!==1) throw new RuntimeException('Could not enable database foreign-key protection.');
    $backup=$root.'/storage/app/private/fresh-start-backups/'.date('Ymd-His').'-'.bin2hex(random_bytes(4));
    if(!mkdir($backup,0700,true) && !is_dir($backup)) throw new RuntimeException('Could not create the private backup directory.');
    $snapshot=$backup.'/database-before-reset.sqlite';
    $pdo->exec('VACUUM INTO '.$pdo->quote($snapshot));@chmod($snapshot,0600);
    $test=new PDO('sqlite:'.$snapshot);
    if($test->query('PRAGMA quick_check')->fetchColumn()!=='ok') throw new RuntimeException('The database backup did not pass its integrity check.');
    $test=null;
    // Preserve private attachments before removing their records. Public unit photos are untouched.
    $paths=[];$disk=Storage::disk('local');
    foreach(['reservations'=>'proof_path','payments'=>'proof_path','rental_applications'=>'valid_id_path','maintenance_requests'=>'photo_path'] as $table=>$column) {
        if(!Schema::hasTable($table) || !Schema::hasColumn($table,$column)) continue;
        foreach(DB::table($table)->whereNotNull($column)->pluck($column) as $path) {
            if(!preg_match('~^(reservation-proofs|payment-proofs|valid-ids|maintenance-photos)/[A-Za-z0-9._-]+$~D',$path)) continue;
            if(!$disk->exists($path)) continue;
            $source=$disk->path($path);$real=realpath($source);$storageRoot=realpath($disk->path(''));
            if($real===false || $storageRoot===false || !str_starts_with(str_replace('\\','/',$real),rtrim(str_replace('\\','/',$storageRoot),'/').'/') || is_link($source)) throw new RuntimeException('A private attachment points outside its expected storage directory.');
            $target=$backup.'/attachments/'.$path;
            if(!is_dir(dirname($target)) && !mkdir(dirname($target),0700,true)) throw new RuntimeException('Could not create an attachment backup directory.');
            if(!copy($source,$target) || hash_file('sha256',$source)!==hash_file('sha256',$target)) throw new RuntimeException('A private attachment could not be backed up.');
            @chmod($target,0600);$paths[$path]=$target;
        }
    }
    $note="Fresh-start backup. Database: database-before-reset.sqlite\nOwner accounts, unit listings and private receipt/maintenance/ID attachments were backed up before reset.\nStop the server before restoring. Keep your existing .env and APP_KEY. Restore the SQLite backup to the configured DB_DATABASE path and copy attachments/ back into storage/app/private as needed.\n";
    if(file_put_contents($backup.'/RESTORE.txt',$note,LOCK_EX)!==strlen($note)) throw new RuntimeException('Could not write backup restoration notes.');
    DB::transaction(function()use($tables,$owners){
        // Delete children first; foreign-key checks stay enabled for the whole operation.
        foreach($tables as $table) if(Schema::hasTable($table)) DB::table($table)->delete();
        $tenantIds=DB::table('users')->where('is_admin',false)->pluck('id');
        $tenantEmails=DB::table('users')->where('is_admin',false)->pluck('email');
        if(Schema::hasTable('tenant_notifications')) DB::table('tenant_notifications')->whereIn('user_id',$tenantIds)->delete();
        if(Schema::hasTable('password_reset_tokens')) DB::table('password_reset_tokens')->whereIn('email',$tenantEmails)->delete();
        if(Schema::hasTable('notifications') && Schema::hasColumn('notifications','notifiable_type')) {
            DB::table('notifications')->where('notifiable_type','App\\Models\\User')->whereIn('notifiable_id',$tenantIds)->delete();
        }
        if(Schema::hasTable('admin_notifications')) DB::table('admin_notifications')->whereIn('route_name',[
            'admin.reservations.show','admin.applications.show','admin.payments.show','admin.bills.show','admin.tenants.show','admin.maintenance.show'
        ])->delete();
        DB::table('users')->where('is_admin',false)->delete();
        $updates=['status'=>'available'];if(Schema::hasColumn('rooms','updated_at'))$updates['updated_at']=now();
        DB::table('rooms')->update($updates);
        // Invalidate old tenant logins, guest reservation sessions and account setup attempts.
        if(Schema::hasTable('sessions')) DB::table('sessions')->delete();
        if(DB::table('users')->where('is_admin',true)->orderBy('id')->get()->toJson()!==$owners) throw new RuntimeException('Owner account preservation check failed. Reset rolled back.');
        if(DB::table('users')->where('is_admin',false)->exists() || DB::table('rooms')->where('status','!=','available')->exists()) throw new RuntimeException('The reset did not reach the expected empty state.');
        foreach($tables as $table) if(Schema::hasTable($table) && DB::table($table)->exists()) throw new RuntimeException('The reset left records in '.$table.'.');
        if(DB::select('PRAGMA foreign_key_check')) throw new RuntimeException('Foreign-key verification failed. Reset rolled back.');
    });
    $retained=0;
    foreach($paths as $path=>$copy) { try { if(!$disk->delete($path))$retained++; } catch(Throwable $e) { $retained++; } }
    echo "\nFresh start complete: no tenants, reservations, payments, bills or assignments. All units are Available.\n";
    echo "Your owner account/password and unit photos/listings were preserved. Sign in again after restarting the server.\n";
    echo "Backup: $backup\n";
    if($retained) echo "$retained private file(s) could not be removed from active storage; backups and deleted database records are intact.\n";
} catch(Throwable $e) {
    fwrite(STDERR,"Reset stopped: ".$e->getMessage()."\n");
    if(isset($backup))fwrite(STDERR,"Backup folder: $backup\n");
    exit(1);
}
