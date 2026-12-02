<?php
namespace App\Services;
use App\Models\History;
class Audit {public static function record(string $type,int $id,string $event,array $data,?int $actor=null):void{History::create(['entity_type'=>$type,'entity_id'=>$id,'event'=>$event,'actor_id'=>$actor,'data'=>$data]);}}
