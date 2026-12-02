<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class BookingService extends Model {
 protected $fillable=['booking_id','service_id','quantity','unit_price','total_amount'];
 protected function casts():array{return ['unit_price'=>'decimal:2','total_amount'=>'decimal:2'];} public function service(){return $this->belongsTo(Service::class);}
}
