<?php
namespace App\Services;
use App\Models\{User,Role};
use Illuminate\Support\Facades\DB;
class UserService {
 public function save(User $u,array $d,User $actor):User{
  $roles=$d['roles'];unset($d['roles']);
  return DB::transaction(function()use($u,$d,$roles,$actor){
   if($u->exists)$u=User::lockForUpdate()->findOrFail($u->id);
   abort_if(!$actor->hasRole('super_admin')&&(in_array('super_admin',$roles,true)||($u->exists&&$u->hasRole('super_admin'))),403);
   abort_if($u->id===$actor->id && (!$d['is_active']||(!in_array('super_admin',$roles,true)&&$u->hasRole('super_admin'))),422);
   $u->fill($d)->save();$u->roles()->sync(Role::whereIn('slug',$roles)->pluck('id'));
   if(in_array('guest',$roles,true)&&!$u->guest()->exists()){$parts=explode(' ',trim($u->name),2);$u->guest()->create(['first_name'=>$parts[0],'last_name'=>$parts[1]??$parts[0],'email'=>$u->email,'phone'=>$u->phone]);}
   return $u->load('roles.permissions');
  });
 }
}
