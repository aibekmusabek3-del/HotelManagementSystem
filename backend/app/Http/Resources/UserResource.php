<?php
namespace App\Http\Resources;
use Illuminate\Http\Resources\Json\JsonResource;
class UserResource extends JsonResource { public function toArray($request):array{return ['id'=>$this->id,'name'=>$this->name,'email'=>$this->email,'phone'=>$this->phone,'avatar'=>$this->avatar,'is_active'=>$this->is_active,'last_login_at'=>$this->last_login_at,'roles'=>$this->roles->pluck('slug'),'permissions'=>$this->roles->flatMap(fn($r)=>$r->permissions->pluck('slug'))->unique()->values()];}}
