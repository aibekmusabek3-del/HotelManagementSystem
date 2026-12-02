<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class ReportExport extends Model {
 protected $fillable=['user_id','filters','format','status','path'];
 protected function casts():array{return ['filters'=>'array'];} protected $hidden=['path'];
}
