<?php
namespace App\Providers;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\{Route,URL};
use Illuminate\Routing\Router;
class OnlineDemoServiceProvider extends ServiceProvider {
 public function boot(Router $router):void {
  if(!config('online-demo.enabled'))return;
  // Free instances cannot use Gmail SMTP. Preserve truthful email state.
  config(['mail.default'=>'log']);
  URL::forceRootUrl(config('app.url'));if(str_starts_with(config('app.url'),'https://'))URL::forceScheme('https');
  $this->callAfterResolving(\Illuminate\Contracts\Http\Kernel::class,fn($kernel)=>$kernel->pushMiddleware(\App\Http\Middleware\OnlineDemoNotice::class));
  if(!$this->app->routesAreCached())Route::middleware(['web','auth',\App\Http\Middleware\EnsureAdmin::class])
   ->post('/admin/demo/reservations/{reservation}/accounts',[\App\Http\Controllers\OnlineDemoAccountController::class,'store'])->name('demo.accounts');
 }
}
