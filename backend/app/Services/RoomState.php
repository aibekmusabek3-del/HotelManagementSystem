<?php
namespace App\Services;
use App\Models\{Room,Stay,Booking};
use Illuminate\Validation\ValidationException;
class RoomState {
 public const STATUSES=['available','occupied','cleaning','maintenance','out_of_service'];
 public static function hasStay(Room $room):bool{return Stay::whereHas('booking',fn($q)=>$q->where('room_id',$room->id))->whereNull('checked_out_at')->exists();}
 public static function change(Room $room,string $status,?int $actor):void{if($room->status!==$status){$old=$room->status;$room->update(['status'=>$status]);Audit::record('room',$room->id,'status',['from'=>$old,'to'=>$status],$actor);}}
 // Caller holds the room row lock. Out of service is explicitly administrative.
 public static function refresh(Room $room,?int $actor):void{
  if($room->status==='out_of_service')return;
  $open=$room->tasks()->whereIn('status',['pending','assigned','in_progress']);
  $status=(clone $open)->whereIn('type',['repair','maintenance'])->exists()?'maintenance':(self::hasStay($room)?'occupied':($open->exists()?'cleaning':'available'));
  self::change($room,$status,$actor);
 }
 public static function manual(Room $room,string $status,int $actor):void{
  if(!in_array($status,['available','out_of_service'],true))throw ValidationException::withMessages(['status'=>'Статус определяется проживанием или задачами обслуживания']);
  if($status==='out_of_service'){
   if(self::hasStay($room)||$room->bookings()->whereIn('status',BookingService::ACTIVE)->where('check_out','>',today())->exists())throw ValidationException::withMessages(['status'=>'Номер имеет активное бронирование']);
   self::change($room,$status,$actor);
  }else{
   if(self::hasStay($room)||$room->tasks()->whereIn('status',['pending','assigned','in_progress'])->exists())throw ValidationException::withMessages(['status'=>'Номер ещё не готов']);
   self::change($room,'available',$actor);
  }
 }
}
