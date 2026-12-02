<?php
namespace App\Services;
use App\Models\Guest;
use Illuminate\Support\Facades\DB;
class GuestService {
 public function search(string $s){return Guest::when($s!=='',fn($q)=>$q->where(fn($x)=>$x->where('first_name','like',"%$s%")->orWhere('last_name','like',"%$s%")->orWhere('phone','like',"%$s%")->orWhere('email','like',"%$s%")))->orderBy('last_name')->paginate(25);}
 public function save(Guest $guest,array $data):Guest{return DB::transaction(function()use($guest,$data){if($guest->exists)$guest=Guest::lockForUpdate()->findOrFail($guest->id);$guest->fill($data)->save();return $guest;});}
 public function archive(Guest $guest):void{DB::transaction(function()use($guest){$guest=Guest::lockForUpdate()->findOrFail($guest->id);abort_if($guest->bookings()->whereIn('status',BookingService::ACTIVE)->exists(),422,'Есть активные бронирования');$guest->delete();});}
 public function history(Guest $guest){return $guest->bookings()->with('room','stay')->latest('check_in')->paginate(25);}
}
