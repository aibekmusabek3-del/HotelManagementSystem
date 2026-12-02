<?php
namespace App\Http\Controllers;
use App\Models\Guest;
use App\Http\Requests\StoreGuestRequest;
use App\Http\Resources\GuestResource;
use App\Services\GuestService;
use Illuminate\Http\Request;
class GuestController {
 public function index(Request $r,GuestService $s){return GuestResource::collection($s->search($r->validate(['search'=>'nullable|string|max:100'])['search']??''));}
 public function show(Guest $guest){return new GuestResource($guest);}
 public function store(StoreGuestRequest $r,GuestService $s){return (new GuestResource($s->save(new Guest,$r->permitted())))->response()->setStatusCode(201);}
 public function update(StoreGuestRequest $r,Guest $guest,GuestService $s){return new GuestResource($s->save($guest,$r->permitted()));}
 public function destroy(Guest $guest,GuestService $s){$s->archive($guest);return response()->noContent();}
 public function history(Guest $guest,GuestService $s){return $s->history($guest);}
}
