<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Payment extends Model {
 protected $fillable=['booking_id','amount','refunded_amount','currency','method','status','paid_at','created_by','idempotency_key'];
 protected $hidden=['idempotency_key'];
 protected function casts():array{return ['amount'=>'decimal:2','refunded_amount'=>'decimal:2'];}
}
