<?php
namespace App\Services;
use App\Models\{Booking,Payment};
use Illuminate\Support\Facades\DB;
class PaymentCallbackService {
 public function apply(array $d):array{return DB::transaction(function()use($d){$p=Payment::findOrFail($d['payment_id']);Booking::lockForUpdate()->findOrFail($p->booking_id);$p=Payment::lockForUpdate()->findOrFail($p->id);if($p->status===$d['status'])return ['success'=>true];abort_unless($p->status==='pending',409);if($d['status']==='paid' && \App\Services\Money::cents($p->amount)>\App\Services\Money::cents((new FinanceService)->balance(Booking::findOrFail($p->booking_id))['balance']))abort(422,'Сумма превышает остаток');$p->update(['status'=>$d['status'],'paid_at'=>$d['status']==='paid'?now():null]);Audit::record('payment',$p->id,'webhook',['status'=>$p->status]);return ['success'=>true];});
 }
}
