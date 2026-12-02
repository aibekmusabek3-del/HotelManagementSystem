<?php
namespace App\Http\Controllers;
use App\Models\{Booking,Payment,History};
use App\Services\{FinanceService,Access,LocalPaymentGateway};
use App\Http\Requests\PaymentRequest;
use Illuminate\Http\Request;
class FinanceController {
 public function invoice(Request $r,Booking $booking,FinanceService $s){Access::booking($r->user(),$booking);return ['booking'=>$booking->load('room','guest','services.service','payments'),'amounts'=>$s->balance($booking),'history'=>History::where(fn($q)=>$q->where(fn($x)=>$x->where('entity_type','payment')->whereIn('entity_id',$booking->payments()->select('id')))->orWhere(fn($x)=>$x->where('entity_type','booking')->where('entity_id',$booking->id)->where('event','service_charged')))->orderBy('id')->get()];}
 public function pay(PaymentRequest $r,Booking $booking,FinanceService $s){$key=$r->header('Idempotency-Key');abort_unless(is_string($key)&&preg_match('/^[A-Za-z0-9_-]{8,100}$/D',$key),422,'Требуется Idempotency-Key');return response()->json($s->pay($booking,$r->validated(),$r->user(),$key),201);}
 public function charge(Request $r,Booking $booking,FinanceService $s){return response()->json($s->charge($booking,$r->validate(['service_id'=>'required|exists:services,id','quantity'=>'required|integer|min:1|max:1000']),$r->user()),201);}
 public function refund(Request $r,Booking $booking,Payment $payment,FinanceService $s){$d=$r->validate(['amount'=>['required','string','regex:/^\d{1,10}(\.\d{1,2})?$/','gt:0']]);return $s->refund($booking,$payment,$d['amount'],$r->user());}
 // Local signed callback contract; no external payment provider is connected.
 public function webhook(Request $r,LocalPaymentGateway $gateway,\App\Services\PaymentCallbackService $service){abort_unless($gateway->verify($r->getContent(),(string)$r->header('X-Signature')),401);$d=$r->validate(['payment_id'=>'required|integer','status'=>'required|in:paid,failed']);return response()->json($service->apply($d));}
}
