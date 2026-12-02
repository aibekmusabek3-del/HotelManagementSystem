<?php
namespace App\Services;
use App\Models\{Booking,Guest,Room,User};
use App\Jobs\SendBookingConfirmation;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Carbon\CarbonImmutable;
class BookingService {
 public const ACTIVE=['pending','confirmed','checked_in'];
 public function create(array $d,User $actor):Booking{return DB::transaction(function()use($d,$actor){$room=Room::with('roomType')->lockForUpdate()->findOrFail($d['room_id']);$guest=$actor->hasAccess('bookings.manage')?Guest::lockForUpdate()->findOrFail($d['guest_id']):$actor->guest()->lockForUpdate()->firstOrFail();if(in_array($room->status,['maintenance','out_of_service'],true))$this->invalid('room_id','Номер недоступен');$from=CarbonImmutable::parse($d['check_in'])->startOfDay();$to=CarbonImmutable::parse($d['check_out'])->startOfDay();if($from->lt(today())||$to->lte($from))$this->invalid('check_out','Некорректный период');$n=(int)$from->diffInDays($to);if($n>365)$this->invalid('check_out','Максимум 365 ночей');if($d['guests_count']>$room->roomType->capacity)$this->invalid('guests_count','Превышена вместимость');if(Booking::where('room_id',$room->id)->whereIn('status',self::ACTIVE)->where('check_in','<',$d['check_out'])->where('check_out','>',$d['check_in'])->lockForUpdate()->first())$this->invalid('room_id','Номер занят на выбранные даты');$b=Booking::create(array_merge($d,['guest_id'=>$guest->id,'nightly_price'=>$room->roomType->nightly_price,'total_amount'=>Money::bounded($n*Money::cents($room->roomType->nightly_price)),'status'=>'pending']));Audit::record('booking',$b->id,'status',['from'=>null,'to'=>'pending'],$actor->id);return $b->load('room','guest');},3);}
 public static function status(Booking $b,string $to,int $actor):void{$old=$b->status;$b->update(['status'=>$to]);Audit::record('booking',$b->id,'status',['from'=>$old,'to'=>$to],$actor);}
 public function transition(Booking $b,string $to,User $actor):Booking{Access::booking($actor,$b);return DB::transaction(function()use($b,$to,$actor){$room=Room::lockForUpdate()->findOrFail($b->room_id);$b=Booking::lockForUpdate()->findOrFail($b->id);$allowed=['pending'=>['confirmed','cancelled'],'confirmed'=>['cancelled','no_show']];if(!in_array($to,$allowed[$b->status]??[],true))$this->invalid('status','Недопустимый переход');if(!$actor->hasAccess('bookings.manage')&&$to!=='cancelled')abort(403);if($to==='confirmed'&&in_array($room->status,['maintenance','out_of_service'],true))$this->invalid('room_id','Номер недоступен');self::status($b,$to,$actor->id);if($to==='confirmed')SendBookingConfirmation::dispatch($b->id)->afterCommit();return $b;},3);}
 private function invalid(string $field,string $msg):never{throw ValidationException::withMessages([$field=>$msg]);}
}
