<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Guest extends Model {
 protected $fillable=['user_id','first_name','last_name','email','phone','document_type','document_number','preferences','notes'];
 use \Illuminate\Database\Eloquent\SoftDeletes; protected $hidden=['document_type','document_number','notes']; public function bookings(){return $this->hasMany(Booking::class);}
}
