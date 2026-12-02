<?php
namespace App\Http\Controllers;
use App\Models\{Booking,Room};
use App\Services\{BookingService,Access,FinanceService};
use App\Http\Requests\BookingRequest;
use Illuminate\Http\Request;
class BookingController {
 public function index(Request $r){$d=$r->validate(['status'=>'nullable|string','from'=>'nullable|date_format:Y-m-d','to'=>'nullable|date_format:Y-m-d']);$u=$r->user();return Booking::with('room','guest','stay')->when(!$u->hasAccess('bookings.manage')&&!$u->hasAccess('payments.view'),fn($q)=>$q->whereHas('guest',fn($x)=>$x->where('user_id',$u->id)))->when($d['status']??null,fn($q,$v)=>$q->where('status',$v))->when($d['from']??null,fn($q,$v)=>$q->where('check_out','>',$v))->when($d['to']??null,fn($q,$v)=>$q->where('check_in','<',$v))->latest('id')->paginate(25);}
 public function store(BookingRequest $r,BookingService $s){return response()->json($s->create($r->validated(),$r->user()),201);}
 public function show(Request $r,Booking $booking){Access::booking($r->user(),$booking);$booking->load('room','guest','stay');if($r->user()->hasAccess('bookings.manage')||$r->user()->hasAccess('payments.view'))$booking->load('history');else $booking->load(['history'=>fn($q)=>$q->where('event','status')]);return $booking;}
 public function status(Request $r,Booking $booking,BookingService $s){$d=$r->validate(['status'=>'required|in:confirmed,cancelled,no_show']);return $s->transition($booking,$d['status'],$r->user());}
 public function calendar(Request $r){$d=$r->validate(['from'=>'required|date_format:Y-m-d','to'=>'required|date_format:Y-m-d|after:from']);abort_if(\Carbon\CarbonImmutable::parse($d['from'])->diffInDays($d['to'])>62,422);$rooms=Room::with(['roomType','bookings'=>fn($q)=>$q->whereIn('status',BookingService::ACTIVE)->where('check_in','<',$d['to'])->where('check_out','>',$d['from'])->select('id','room_id','check_in','check_out','status')])->orderBy('number')->get();if(!$r->user()->hasAccess('bookings.manage'))foreach($rooms as $room){$room->bookings->each(fn($b)=>$b->makeHidden(['id','status']));}return $rooms;}
}
