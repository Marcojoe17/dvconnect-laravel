<?php
namespace App\Http\Controllers;
use App\Models\Room;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
class RoomController extends Controller {
 public const STATUSES=['available'=>'Available','partially_occupied'=>'Partially Occupied','occupied'=>'Fully Occupied'];
 public function index(Request $request){
  $data=$request->validate(['status'=>['nullable','array','max:3'],'status.*'=>['string',Rule::in(array_keys(self::STATUSES))],'q'=>['nullable','string','max:120']]);
  $selectedStatuses=array_values(array_unique($data['status']??[]));
  // Existing links to available=1 continue to include units with bookable shared slots.
  if(!$selectedStatuses && $request->boolean('available'))$selectedStatuses=['available','partially_occupied'];
  $search=trim($data['q']??'');
  $rooms=Room::query()->when($search!=='',function($q)use($search){$like='%'.str_replace(['%','_'],['\\%','\\_'],$search).'%';
   $q->where(fn($q)=>$q->where('name','like',$like)->orWhere('description','like',$like)->orWhere('type','like',$like));
  })->orderBy('id')->get()->filter(fn($room)=>!$selectedStatuses || in_array($room->availability_status,$selectedStatuses,true))->values();
  return view('rooms.index',compact('rooms','search','selectedStatuses')+['statusOptions'=>self::STATUSES]);
 }
 public function show(Room $room){return view('rooms.show',compact('room'));}
}
