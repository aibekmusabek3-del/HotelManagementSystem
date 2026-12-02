<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class RoomType extends Model {
 protected $fillable=['name','capacity','features','nightly_price'];
 protected function casts():array{return ['nightly_price'=>'decimal:2','capacity'=>'integer'];}
}
