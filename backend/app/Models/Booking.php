<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Booking extends Model {
 protected $fillable=['guest_id','room_id','check_in','check_out','guests_count','nightly_price','total_amount','status'];
 protected function casts():array{return ['check_in'=>'date:Y-m-d','check_out'=>'date:Y-m-d','nightly_price'=>'decimal:2','total_amount'=>'decimal:2'];} public function guest(){return $this->belongsTo(Guest::class)->withTrashed();} public function room(){return $this->belongsTo(Room::class);} public function stay(){return $this->hasOne(Stay::class);} public function payments(){return $this->hasMany(Payment::class);} public function services(){return $this->hasMany(BookingService::class);} public function history(){return $this->hasMany(History::class,'entity_id')->where('entity_type','booking');}
}
