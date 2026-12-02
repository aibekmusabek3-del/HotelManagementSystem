<?php
namespace App\Jobs;
use App\Models\Booking;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\{InteractsWithQueue,SerializesModels};
use Illuminate\Support\Facades\Mail;
class SendBookingConfirmation implements ShouldQueue {
 use Dispatchable,InteractsWithQueue,Queueable,SerializesModels;
 public int $tries=3;
 public function __construct(public int $bookingId){}
 public function handle():void{$b=Booking::with('guest','room')->findOrFail($this->bookingId);if($b->guest->email&&$b->status==='confirmed')Mail::raw('Бронирование №'.$b->id.' подтверждено. Номер '.$b->room->number.', заезд '.$b->check_in->format('Y-m-d').', выезд '.$b->check_out->format('Y-m-d'),fn($m)=>$m->to($b->guest->email)->subject('Подтверждение бронирования'));}
}
