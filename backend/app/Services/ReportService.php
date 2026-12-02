<?php
namespace App\Services;
use App\Models\{Booking,Room,HousekeepingTask};
use Carbon\CarbonImmutable as Date;
class ReportService {
 public function report(array $d,bool $financial):array{
  $from=Date::parse($d['from'])->startOfDay();$to=Date::parse($d['to'])->startOfDay();$days=(int)$from->diffInDays($to);$floor=$d['floor_id']??null;
  $rooms=Room::when($floor,fn($q,$v)=>$q->where('floor_id',$v))->get(['id','status']);$roomIds=$rooms->pluck('id');$available=$rooms->where('status','!=','out_of_service')->count()*$days;
  $bookings=Booking::with(['room:id,number','guest:id,first_name,last_name','payments','services','stay'])->whereIn('room_id',$roomIds)->where('check_in','<',$to->toDateString())->where('check_out','>',$from->toDateString())->get();
  $nights=0;$revenue=0;$debt=0;$sold=0;$daily=array_fill_keys(array_map(fn($i)=>$from->addDays($i)->toDateString(),range(0,$days-1)),0);$arrivals=[];$departures=[];
  foreach($bookings as $b){$in=Date::parse($b->check_in);$out=Date::parse($b->check_out);if(in_array($b->status,['confirmed','checked_in','checked_out'],true)){$start=$in->max($from);$end=$out->min($to);$n=(int)$start->diffInDays($end);$nights+=$n;$sold++;$revenue+=$n*Money::cents($b->nightly_price);foreach($daily as $day=>$value)if($day>=$start->toDateString()&&$day<$end->toDateString())$daily[$day]++;$total=Money::cents($b->total_amount);foreach($b->services as $s)$total+=Money::cents($s->total_amount);$paid=0;foreach($b->payments as $p)if(in_array($p->status,['paid','refunded','partially_refunded'],true))$paid+=Money::cents($p->amount)-Money::cents($p->refunded_amount);$debt+=max(0,$total-$paid);}
   $event=['id'=>$b->id,'room'=>$b->room->number,'guest'=>$b->guest->first_name.' '.$b->guest->last_name,'status'=>$b->status];if(in_array($b->status,['confirmed','checked_in','checked_out'],true)){if($in->gte($from)&&$in->lt($to))$arrivals[]=$event+['date'=>$in->toDateString()];if($out->gte($from)&&$out->lt($to))$departures[]=$event+['date'=>$out->toDateString()];}}
  // Departures on the first day are not part of the overlapping night cohort.
  foreach(Booking::with('room:id,number','guest:id,first_name,last_name')->whereIn('room_id',$roomIds)->whereDate('check_out',$from->toDateString())->whereIn('status',['confirmed','checked_in','checked_out'])->get() as $b)$departures[]=['id'=>$b->id,'room'=>$b->room->number,'guest'=>$b->guest->first_name.' '.$b->guest->last_name,'status'=>$b->status,'date'=>$from->toDateString()];
  $tasks=HousekeepingTask::whereIn('room_id',$roomIds)->where('created_at','>=',$from)->where('created_at','<',$to)->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total','status');
  $ratio=fn(int $a,int $b)=>$b?Money::decimal(intdiv($a*100+intdiv($b,2),$b)):'0.00';
  $result=['period'=>$d,'room_nights'=>$nights,'available_nights'=>$available,'occupancy_percent'=>$ratio($nights*100,$available),'average_stay'=>$ratio($nights,$sold),'cancellations'=>$bookings->where('status','cancelled')->count(),'housekeeping'=>$tasks,'daily'=>$daily,'arrivals'=>$arrivals,'departures'=>$departures,'bookings_by_status'=>$bookings->countBy('status')];
  if($financial)$result+=['room_revenue'=>Money::decimal($revenue),'debt'=>Money::decimal($debt),'adr'=>Money::decimal($nights?intdiv($revenue+intdiv($nights,2),$nights):0),'revpar'=>Money::decimal($available?intdiv($revenue+intdiv($available,2),$available):0),'currency'=>'KZT'];return $result;
 }
}
