<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Stay extends Model {
 protected $fillable=['booking_id','checked_in_at','checked_in_by','checked_out_at','checked_out_by'];
 public function booking(){return $this->belongsTo(Booking::class);}
}
