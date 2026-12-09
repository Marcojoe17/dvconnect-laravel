<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\RentalApplication;
use App\Models\Room;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class RoomController extends Controller
{
    public function index()
    {
        return view('admin.rooms.index', ['rooms' => Room::withCount(['tenancies as active_tenants_count' => fn ($q) => $q->active()])->orderByRaw('CASE WHEN unit_number IS NULL THEN 1 ELSE 0 END')->orderBy('unit_number')->orderBy('id')->paginate(20)]);
    }
    public function create() { return view('admin.rooms.form', ['room' => new Room]); }
    public function show(Room $room)
    {
        return view('admin.rooms.show', ['room' => $room, 'tenancies' => $room->tenancies()->with('user')->active()->get()]);
    }
    public function edit(Room $room) { return view('admin.rooms.form', compact('room')); }

    private function data(Request $request, ?Room $room = null): array
    {
        $capacities = range(1, 12);
        // Keep a larger legacy unit editable without silently reducing its capacity.
        if ($room?->exists && (int) $room->capacity > 12) $capacities[] = (int) $room->capacity;
        $data = $request->validate([
            'unit_number' => ['required', 'integer', 'min:1', 'max:999999', Rule::unique('rooms','unit_number')->ignore($room?->id)],
            'type' => ['required', Rule::in(array_keys(Room::TYPES))],
            'price' => ['required', 'integer', 'min:0', 'max:99999999'],
            'capacity' => ['exclude_if:type,commercial', 'required', 'integer', Rule::in($capacities)],
            'bedroom_count' => ['exclude_if:type,commercial','nullable','integer','min:1','max:50'],
            'photos_upload' => ['nullable','array','max:10'],
            'photos_upload.*' => ['image','mimes:jpg,jpeg,png','max:4096'],
            'size_sqm' => ['nullable', 'integer', 'min:1', 'max:65535'],
            'status' => ['required', Rule::in(['available', 'occupied'])],
            'amenities' => ['nullable', 'array', 'max:30'],
            'amenities.*' => ['string', 'max:120', 'distinct'],
            'description' => ['nullable', 'string', 'max:4000'],
            'photo_upload' => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:4096'],
        ]);
        $data['name'] = 'Unit '.(int)$data['unit_number'];
        $allowed=array_unique(array_merge(Room::AMENITIES, $room?->amenities ?? []));
        if(array_diff($data['amenities'] ?? [],$allowed)) throw ValidationException::withMessages(['amenities'=>'Choose amenities from the checklist.']);
        $data['amenities']=array_values($data['amenities'] ?? []);
        unset($data['photo_upload'], $data['photos_upload']);
        if ($data['type']==='commercial') { $data['capacity']=1; $data['bedroom_count']=null; }
        elseif (empty($data['bedroom_count'])) $data['bedroom_count']=1;
        return $data;
    }
    public function store(Request $request)
    {
        $data = $this->data($request);
        $paths=[];
        try {
            foreach($request->file('photos_upload',[]) as $upload) $paths[]=$upload->store('room-photos','public');
            if($request->hasFile('photo_upload')) array_unshift($paths,$request->file('photo_upload')->store('room-photos','public'));
            $data['photos']=array_map(fn($p)=>'storage/'.$p,$paths);
            if($paths) $data['photo']='storage/'.$paths[0];
            $room=Room::create($data);
        } catch(\Throwable $e) { foreach($paths as $path) Storage::disk('public')->delete($path); if($e instanceof \Illuminate\Database\UniqueConstraintViolationException)throw ValidationException::withMessages(['unit_number'=>'This unit number is already in use.']); throw $e; }
        return redirect()->route('admin.rooms.show',$room)->with('status','Unit added.');
    }
    public function update(Request $request, Room $room) {
        $data=$this->data($request,$room);$paths=[];
        try {
            $oldPhotos=DB::transaction(function()use($request,$room,$data,&$paths) {
                $record=Room::whereKey($room->id)->lockForUpdate()->firstOrFail();
                $assigned=$record->tenancies()->whereNull('closed_at')->where(fn($q)=>$q->whereNull('end_date')->orWhereDate('end_date','>=',today()))->count();
                $holds=\App\Models\Reservation::where('room_id',$record->id)->where('status','completed')->whereNull('tenancy_id')->sum('occupant_count');
                if($assigned+$holds>(int)$data['capacity'] || ($assigned>0 && $data['status']==='available')) throw ValidationException::withMessages(['capacity'=>'Existing assignments and confirmed reservations must fit the capacity.']);
                $old=array_unique(array_filter(array_merge($record->photos??[],[$record->photo])));
                foreach($request->file('photos_upload',[]) as $upload) $paths[]=$upload->store('room-photos','public');
                if($request->hasFile('photo_upload')) array_unshift($paths,$request->file('photo_upload')->store('room-photos','public'));
                if($paths) { $data['photos']=array_map(fn($p)=>'storage/'.$p,$paths);$data['photo']='storage/'.$paths[0]; }
                $record->update($data);return $old;
            },3);
        } catch(\Throwable $e) { foreach($paths as $path) Storage::disk('public')->delete($path); if($e instanceof \Illuminate\Database\UniqueConstraintViolationException)throw ValidationException::withMessages(['unit_number'=>'This unit number is already in use.']); throw $e; }
        if($paths) foreach($oldPhotos as $photo) if(str_starts_with($photo,'storage/room-photos/')) Storage::disk('public')->delete(substr($photo,8));
        return redirect()->route('admin.rooms.show',$room)->with('status','Unit updated.');
    }
    public function destroy(Room $room)
    {
        DB::transaction(function () use ($room) {
            $record = Room::whereKey($room->id)->lockForUpdate()->firstOrFail();
            if ($record->utilityCharges()->exists() || $record->tenancies()->exists() || RentalApplication::where('room_id', $record->id)->exists() || \App\Models\Reservation::where('room_id',$record->id)->exists()) {
                throw ValidationException::withMessages(['room' => 'Units with occupancy or application history cannot be deleted.']);
            }
            $record->delete();
        }, 3);
        foreach(array_unique(array_filter(array_merge($room->photos??[],[$room->photo]))) as $photo) if(str_starts_with($photo,'storage/room-photos/')) Storage::disk('public')->delete(substr($photo,8));
        return redirect()->route('admin.rooms.index')->with('status', 'Unused unit deleted.');
    }
}
