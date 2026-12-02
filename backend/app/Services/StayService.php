<?php
namespace App\Services;
use App\Models\{Booking,Room,Stay,User};
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
class StayService {
 public function checkIn(Booking $booking,User $u):Stay{return DB::transaction(function()use($booking,$u){$room=Room::lockForUpdate()->findOrFail($booking->room_id);$b=Booking::lockForUpdate()->findOrFail($booking->id);if($b->status!=='confirmed'||$b->check_in->gt(today())||$b->check_out->lte(today())||$room->status!=='available'||RoomState::hasStay($room))$this->invalid('Номер или бронь не готовы к заселению');$stay=$b->stay()->create(['checked_in_at'=>now(),'checked_in_by'=>$u->id]);BookingService::status($b,'checked_in',$u->id);RoomState::refresh($room,$u->id);return $stay;},3);}
 public function checkOut(Booking $booking,User $u,?string $reason=null):Stay{return DB::transaction(function()use($booking,$u,$reason){$room=Room::lockForUpdate()->findOrFail($booking->room_id);$b=Booking::lockForUpdate()->findOrFail($booking->id);$stay=$b->stay()->lockForUpdate()->first();if($b->status!=='checked_in'||!$stay||$stay->checked_out_at)$this->invalid('Нет открытого проживания');$balance=(new FinanceService)->balance($b)['balance'];if(Money::cents($balance)>0){if(!$u->hasAccess('stays.override_debt')||!trim((string)$reason))$this->invalid('Необходимо погасить задолженность');Audit::record('booking',$b->id,'debt_override',['balance'=>$balance,'reason'=>$reason],$u->id);}$stay->update(['checked_out_at'=>now(),'checked_out_by'=>$u->id]);BookingService::status($b,'checked_out',$u->id);$task=$room->tasks()->create(['type'=>'checkout_cleaning','priority'=>'high','status'=>'pending']);Audit::record('task',$task->id,'created',['booking_id'=>$b->id],$u->id);RoomState::refresh($room,$u->id);return $stay;},3);}
 private function invalid(string $m):never{throw ValidationException::withMessages(['booking'=>$m]);}
}
