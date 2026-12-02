<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class History extends Model {
 protected $fillable=['entity_type','entity_id','event','actor_id','data','created_at'];
 public $timestamps=false; protected function casts():array{return ['data'=>'array'];} protected static function booted():void{static::updating(fn()=>throw new \LogicException('History is immutable'));static::deleting(fn()=>throw new \LogicException('History is immutable'));}
}
