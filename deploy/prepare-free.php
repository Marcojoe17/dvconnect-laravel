<?php
require __DIR__.'/../vendor/autoload.php';
$port=(string)(getenv('PORT')?:'10000');
if(!ctype_digit($port)||(int)$port<1024||(int)$port>65535)throw new RuntimeException('Invalid server port.');
if(strlen((string)getenv('DEMO_ADMIN_PASSWORD'))<12)throw new RuntimeException('DEMO_ADMIN_PASSWORD must contain at least 12 characters.');
$root=dirname(__DIR__);
foreach(['storage/app/private','storage/app/public','storage/framework/cache/data','storage/framework/sessions','storage/framework/views','storage/logs','bootstrap/cache'] as $dir)if(!is_dir($root.'/'.$dir)&&!mkdir($root.'/'.$dir,0755,true))throw new RuntimeException('Cannot create required directory.');
// Do not retain caches built with another URL or environment.
foreach(['config.php','routes-v7.php'] as $cache)if(is_file($root.'/bootstrap/cache/'.$cache))unlink($root.'/bootstrap/cache/'.$cache);
$database=getenv('DB_DATABASE')?:$root.'/storage/app/private/demo.sqlite';
if(!is_file($database)&&!touch($database))throw new RuntimeException('Cannot create demo database.');
$app=require $root.'/bootstrap/app.php';$kernel=$app->make(Illuminate\Contracts\Console\Kernel::class);$kernel->bootstrap();
if($kernel->call('migrate',['--force'=>true])!==0)throw new RuntimeException('Demo migrations failed.');
if(!App\Models\Room::exists())(new Database\Seeders\RoomSeeder)->run();
$owner=App\Models\User::where('email',App\Support\FixedAdmin::EMAIL)->first();
if(!$owner){$owner=new App\Models\User(['name'=>'Demo Owner','email'=>App\Support\FixedAdmin::EMAIL,'password'=>getenv('DEMO_ADMIN_PASSWORD')]);$owner->is_admin=true;$owner->save();}
elseif(!$owner->is_admin)throw new RuntimeException('The demo owner email is already assigned to a non-admin account.');
App\Models\SiteSetting::firstOrCreate(['id'=>1],['boarding_house_name'=>'DVConnect Demo','downpayment_cents'=>100000]);
if(!is_link($root.'/public/storage')&&!file_exists($root.'/public/storage'))symlink($root.'/storage/app/public',$root.'/public/storage');
if(file_exists('/etc/apache2/ports.conf')){
 file_put_contents('/etc/apache2/ports.conf',"Listen $port\n");
 $conf=file_get_contents($root.'/deploy/apache.conf');file_put_contents('/etc/apache2/sites-available/000-default.conf',str_replace('*:10000','*:'.$port,$conf));
}
echo "DVConnect free demo initialized. Test data is disposable; SMTP email is disabled.\n";
