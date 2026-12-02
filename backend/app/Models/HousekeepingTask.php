<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class HousekeepingTask extends Model {
 protected $fillable=['room_id','assignee_id','type','priority','status','started_at','completed_at','notes'];
 public function room(){return $this->belongsTo(Room::class);} public function assignee(){return $this->belongsTo(User::class,'assignee_id');}
}
