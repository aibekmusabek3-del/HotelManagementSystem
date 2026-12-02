<?php
namespace App\Http\Controllers;
use App\Services\CatalogService;
use App\Http\Requests\CatalogRequest;
use Illuminate\Http\Request;
class CatalogController {
 public function index(Request $r,CatalogService $s){$catalog=$r->route('catalog');$result=$s->list($catalog,$r->validate(['floor_id'=>'sometimes|integer','room_type_id'=>'sometimes|integer','status'=>'sometimes|string|max:30','search'=>'sometimes|string|max:100']));if($catalog==='rooms'&&$r->user()->hasAccess('rooms.manage'))$result->getCollection()->each(fn($room)=>$room->makeVisible('notes'));return $result;}
 public function show(Request $r){$catalog=$r->route('catalog');$m=CatalogService::MODELS[$catalog]::findOrFail((int)$r->route('id'));if($catalog==='rooms'&&$r->user()->hasAccess('rooms.manage'))$m->makeVisible('notes');return $m;}
 public function store(CatalogRequest $r,CatalogService $s){$catalog=$r->route('catalog');return response()->json($s->save($catalog,null,$r->validated(),$r->user()->id),201);}
 public function update(CatalogRequest $r,CatalogService $s){$catalog=$r->route('catalog');$id=(int)$r->route('id');return $s->save($catalog,$id,$r->validated(),$r->user()->id);}
 public function destroy(Request $r,CatalogService $s){$catalog=$r->route('catalog');$id=(int)$r->route('id');$s->delete($catalog,$id);return response()->noContent();}
}
