<?php
namespace App\Http\Middleware;
use Closure;
use Illuminate\Http\Request;
class OnlineDemoNotice {
 public function handle(Request $request,Closure $next) {
  $response=$next($request);
  if(!config('online-demo.enabled')||!str_contains((string)$response->headers->get('Content-Type'),'text/html'))return $response;
  $html=$response->getContent();if(!is_string($html))return $response;
  $banner='<aside role="status" style="padding:14px 18px;margin:12px 0;border:1px solid #cba968;border-radius:12px;background:#fff3cd;color:#59461f;font:600 14px/1.6 system-ui">FREE DEMO · Use fake details only. Do not send money. Test data and uploads may reset. Email delivery is disabled.</aside>';
  $html=preg_replace_callback('~<main\b[^>]*>~i',fn($m)=>$m[0].$banner,$html,1);
  if($request->routeIs('admin.reservations.account')&&$request->user()?->is_admin){
   $reservation=$request->route('reservation');
   $panel=view('demo.account-links',['reservation'=>$reservation,'links'=>$request->session()->get('demo_setup_links.'.$reservation->id,[])])->render();
   $html=str_replace('</main>',$panel.'</main>',$html);
  }
  $response->setContent($html);$response->headers->set('Cache-Control','private, no-store');return $response;
 }
}
