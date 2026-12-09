<?php
namespace App\Support;
class DacsvilleMedia {
 public static function caption(string $path):string {
  return match(basename($path)){'01-entrance.webp'=>'Dacsville entrance','02-covered-parking.webp'=>'Covered parking area','03-courtyard.webp'=>'Courtyard and shared seating',default=>'Dacsville property'};
 }
 public static function images():array {
  $files=glob(public_path('images/dacsville/*'))?:[];natsort($files);$images=[];
  foreach($files as$file){$name=basename($file);if(is_file($file) && preg_match('/^[a-zA-Z0-9_-]+\.(?:jpg|jpeg|png|webp)$/i',$name))$images[]='images/dacsville/'.$name;}
  return array_slice($images,0,16);
 }
}
