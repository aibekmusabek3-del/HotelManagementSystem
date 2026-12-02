<?php
namespace App\Http\Controllers;
use App\Models\Booking;
use App\Services\StayService;
use Illuminate\Http\Request;
class StayController {public function checkIn(Request $r,Booking $booking,StayService $s){return response()->json($s->checkIn($booking,$r->user()),201);}public function checkOut(Request $r,Booking $booking,StayService $s){return $s->checkOut($booking,$r->user(),$r->validate(['reason'=>'nullable|string|max:500'])['reason']??null);}}
