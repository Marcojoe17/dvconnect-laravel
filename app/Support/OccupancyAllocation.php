<?php
namespace App\Support;
use Carbon\Carbon;
use Illuminate\Validation\ValidationException;
class OccupancyAllocation {
 public static function window(string $period,?string $from=null,?string $to=null):array {
  $start=Carbon::parse($period.'-01')->startOfDay();$end=$start->copy()->endOfMonth()->startOfDay();
  $defaultEnd=$start->isAfter(today())?$end:($end->isAfter(today())?today():$end);
  $a=$from?Carbon::parse($from)->startOfDay():$start;$b=$to?Carbon::parse($to)->startOfDay():$defaultEnd;
  if($a->lt($start)||$b->gt($end)||$a->gt($b))throw ValidationException::withMessages(['utility_from'=>'Utility coverage must be an ordered date range within the billing month.']);
  return ['from'=>$a->toDateString(),'to'=>$b->toDateString()];
 }
 public static function days($tenancies,array $window):array {
  $days=[];foreach($tenancies as $t){$start=max($window['from'],$t->move_in_date->toDateString());$end=min($window['to'],$t->end_date?->toDateString()??$window['to']);
   $days[$t->id]=$start<=$end?(int)Carbon::parse($start)->diffInDays(Carbon::parse($end))+1:0;
  }ksort($days,SORT_NUMERIC);return $days;
 }
 public static function rentals(int $total,$tenancies,string $period):array {
  $start=Carbon::parse($period.'-01')->startOfDay();$end=$start->copy()->endOfMonth()->startOfDay();$window=['from'=>$start->toDateString(),'to'=>$end->toDateString()];
  $days=self::days($tenancies,$window);$base=BillingMath::shares($total,0,array_keys($days));$out=[];$monthDays=$start->daysInMonth;
  foreach($tenancies as $t){$monthly=$base[$t->id]['water_cents'];$count=$days[$t->id];$out[$t->id]=['monthly_share_cents'=>$monthly,'rental_cents'=>intdiv($monthly*$count+intdiv($monthDays,2),$monthDays),
   'occupied_days'=>$count,'month_days'=>$monthDays,'from'=>max($window['from'],$t->move_in_date->toDateString()),'to'=>min($window['to'],$t->end_date?->toDateString()??$window['to'])];}
  return $out;
 }
 public static function amount(int $cents,array $weights):array {
  ksort($weights,SORT_NUMERIC);$total=array_sum($weights);$out=array_fill_keys(array_keys($weights),0);
  if(!$total){if($cents)throw ValidationException::withMessages(['utility_from'=>'No tenant occupied the unit within this utility coverage period.']);return $out;}
  $remainders=[];foreach($weights as $id=>$days){$out[$id]=intdiv($cents*$days,$total);$remainders[$id]=($cents*$days)%$total;}
  $ids=array_keys($weights);usort($ids,fn($a,$b)=>($remainders[$b]<=>$remainders[$a])?:($a<=>$b));
  $left=$cents-array_sum($out);foreach(array_slice($ids,0,$left)as$id)$out[$id]++;
  return $out;
 }
 public static function utilities(int $water,int $electricity,array $days):array {
  $w=self::amount($water,$days);$e=self::amount($electricity,$days);$shares=[];
  foreach($days as$id=>$count)$shares[$id]=['water_cents'=>$w[$id],'electricity_cents'=>$e[$id]];return $shares;
 }
}
