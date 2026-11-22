<?php
// Put this file inside dvconnect-app beside artisan: php install-login-button.php
if (PHP_SAPI !== 'cli') { http_response_code(403); exit('Run this update from Command Prompt.'); }
$root=getcwd();$relative='resources/views/layouts/auth.blade.php';
if (!is_file($root.'/artisan') || !is_file($root.'/'.$relative)) { fwrite(STDERR,"Put this installer inside dvconnect-app, beside artisan. The reservation workflow update must already be installed.\n");exit(1); }
$css=base64_decode('LmF1dGgtcGFnZSAuYXV0aC1ob21lLmJ0biB7CiAgZGlzcGxheTogaW5saW5lLWZsZXg7IGFsaWduLWl0ZW1zOiBjZW50ZXI7IGp1c3RpZnktY29udGVudDogY2VudGVyOyBnYXA6IDEwcHg7CiAgbWluLWhlaWdodDogNDhweDsgbWF4LXdpZHRoOiAxMDAlOyBwYWRkaW5nOiAxMnB4IDE4cHg7IG1hcmdpbi1ib3R0b206IDI4cHg7CiAgYm9yZGVyOiAxcHggc29saWQgI2Q1YmQ5MjsgYm9yZGVyLXJhZGl1czogMTJweDsgYmFja2dyb3VuZDogI2Y4ZWZkZjsKICBjb2xvcjogIzIzM2I1MjsgZm9udDogaW5oZXJpdDsgZm9udC1zaXplOiAuOXJlbTsgZm9udC13ZWlnaHQ6IDcwMDsKICBsaW5lLWhlaWdodDogMS40OyB0ZXh0LWRlY29yYXRpb246IG5vbmU7IGJveC1zaGFkb3c6IDAgM3B4IDhweCByZ2IoMzUgNTkgODIgLyA3JSk7CiAgdHJhbnNpdGlvbjogdHJhbnNmb3JtIC4xOHMgZWFzZSwgYmFja2dyb3VuZCAuMThzIGVhc2UsIGJveC1zaGFkb3cgLjE4cyBlYXNlOwp9Ci5hdXRoLXBhZ2UgLmF1dGgtaG9tZS5idG46dmlzaXRlZCB7IGNvbG9yOiAjMjMzYjUyOyB9Ci5hdXRoLXBhZ2UgLmF1dGgtaG9tZS5idG4gc3ZnIHsgd2lkdGg6IDE5cHg7IGhlaWdodDogMTlweDsgZmxleC1zaHJpbms6IDA7IHRyYW5zaXRpb246IHRyYW5zZm9ybSAuMThzIGVhc2U7IH0KLmF1dGgtcGFnZSAuYXV0aC1ob21lLmJ0bjpob3ZlciB7IGNvbG9yOiAjMjMzYjUyOyBiYWNrZ3JvdW5kOiAjZWNkOWI4OyB0ZXh0LWRlY29yYXRpb246IG5vbmU7IGJveC1zaGFkb3c6IDAgNnB4IDE1cHggcmdiKDM1IDU5IDgyIC8gMTIlKTsgfQouYXV0aC1wYWdlIC5hdXRoLWhvbWUuYnRuOmZvY3VzLXZpc2libGUgeyBvdXRsaW5lOiAzcHggc29saWQgIzIzM2I1Mjsgb3V0bGluZS1vZmZzZXQ6IDRweDsgfQpAbWVkaWEgKGhvdmVyOiBob3ZlcikgeyAuYXV0aC1wYWdlIC5hdXRoLWhvbWUuYnRuOmhvdmVyIHsgdHJhbnNmb3JtOiB0cmFuc2xhdGVZKC0ycHgpOyB9IC5hdXRoLXBhZ2UgLmF1dGgtaG9tZS5idG46aG92ZXIgc3ZnIHsgdHJhbnNmb3JtOiB0cmFuc2xhdGVYKC0zcHgpOyB9IH0KLmF1dGgtcGFnZSAuYXV0aC1ob21lLmJ0bjphY3RpdmUgeyB0cmFuc2Zvcm06IHRyYW5zbGF0ZVkoMCk7IGJveC1zaGFkb3c6IG5vbmU7IH0KQG1lZGlhIChwcmVmZXJzLXJlZHVjZWQtbW90aW9uOiByZWR1Y2UpIHsKICAuYXV0aC1wYWdlIC5hdXRoLWhvbWUuYnRuLCAuYXV0aC1wYWdlIC5hdXRoLWhvbWUuYnRuIHN2ZyB7IHRyYW5zaXRpb246IG5vbmU7IH0KICAuYXV0aC1wYWdlIC5hdXRoLWhvbWUuYnRuOmhvdmVyLCAuYXV0aC1wYWdlIC5hdXRoLWhvbWUuYnRuOmhvdmVyIHN2ZywgLmF1dGgtcGFnZSAuYXV0aC1ob21lLmJ0bjphY3RpdmUgeyB0cmFuc2Zvcm06IG5vbmU7IH0KfQo=');
$anchor=base64_decode('PGEgY2xhc3M9ImJ0biBhdXRoLWhvbWUiIGhyZWY9Int7IHJvdXRlKCdob21lJykgfX0iPjxzdmcgdmlld0JveD0iMCAwIDI0IDI0IiBmaWxsPSJub25lIiBzdHJva2U9ImN1cnJlbnRDb2xvciIgc3Ryb2tlLXdpZHRoPSIxLjgiIHN0cm9rZS1saW5lY2FwPSJyb3VuZCIgc3Ryb2tlLWxpbmVqb2luPSJyb3VuZCIgYXJpYS1oaWRkZW49InRydWUiIGZvY3VzYWJsZT0iZmFsc2UiPjxwYXRoIGQ9Ik0xOSAxMkg1bTcgNy03LTcgNy03Ii8+PC9zdmc+PHNwYW4+QmFjayB0byBEVkNvbm5lY3Q8L3NwYW4+PC9hPg==');
$head=base64_decode('PCEtLSBEVkNvbm5lY3QgbG9naW4gYmFjayBidXR0b24gLS0+PGxpbmsgcmVsPSJzdHlsZXNoZWV0IiBocmVmPSJ7eyBhc3NldCgnY3NzL2F1dGgtYnV0dG9uLmNzcycpIH19P3Y9e3sgZmlsZW10aW1lKHB1YmxpY19wYXRoKCdjc3MvYXV0aC1idXR0b24uY3NzJykpIH19Ij4=');
$text=file_get_contents($root.'/'.$relative);
if ($text===false) { fwrite(STDERR,"Could not read the auth layout. Nothing changed.\n");exit(1); }
$pattern='~<a\b[^>]*class="[^"]*\bauth-home\b[^"]*"[^>]*>.*?</a>~s';
$text=preg_replace_callback($pattern,static fn()=>$anchor,$text,1,$count);
if ($count!==1 || stripos($text,'</head>')===false) { fwrite(STDERR,"The login Back link or page head was not found. Nothing changed.\n");exit(1); }
if (!str_contains($text,'DVConnect login back button')) $text=preg_replace_callback('~</head>~i',static fn($m)=>$head.$m[0],$text,1);
$files=['public/css/auth-button.css'=>$css,$relative=>$text];
$backup=$root.'/storage/app/private/login-button-backups/'.date('Ymd-His').'-'.bin2hex(random_bytes(3));
if (!mkdir($backup,0700,true) && !is_dir($backup)) { fwrite(STDERR,"Could not create a backup. Nothing changed.\n");exit(1); }
$exists=[];
foreach($files as $path=>$bytes) {
 $exists[$path]=is_file($root.'/'.$path);
 if($exists[$path]) {
  if(!is_dir(dirname($backup.'/'.$path))) mkdir(dirname($backup.'/'.$path),0700,true);
  if(!copy($root.'/'.$path,$backup.'/'.$path)) { fwrite(STDERR,"Backup failed. Nothing changed.\n");exit(1); }
 }
}
$touched=[];
try {
 foreach($files as $path=>$bytes) {
  if(!is_dir(dirname($root.'/'.$path)) && !mkdir(dirname($root.'/'.$path),0755,true)) throw new RuntimeException('Cannot create target directory.');
  $touched[]=$path;
  if(file_put_contents($root.'/'.$path,$bytes,LOCK_EX)!==strlen($bytes)) throw new RuntimeException('Could not write '.$path);
 }
} catch(Throwable $error) {
 foreach($touched as $path) { if($exists[$path]) copy($backup.'/'.$path,$root.'/'.$path);else @unlink($root.'/'.$path); }
 fwrite(STDERR,"Original files restored. ".$error->getMessage()."\n");exit(1);
}
passthru(escapeshellarg(PHP_BINARY).' artisan view:clear',$code);
if($code!==0) { fwrite(STDERR,"Button installed, but view cache clearing failed. Read the error above.\n");exit($code); }
echo "Login Back button installed. No accounts or database records changed.\nBackup: $backup\nRefresh with Ctrl+F5.\n";
