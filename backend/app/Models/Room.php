<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Room extends Model {
 protected $hidden=['notes'];
 protected $fillable=['floor_id','room_type_id','number','status','notes'];
 public function floor(){return $this->belongsTo(Floor::class);} public function roomType(){return $this->belongsTo(RoomType::class);} public function bookings(){return $this->hasMany(Booking::class);} public function tasks(){return $this->hasMany(HousekeepingTask::class);}
}
