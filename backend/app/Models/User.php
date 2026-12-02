<?php
namespace App\Models;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
class User extends Authenticatable {
 use HasFactory;
 protected $fillable=['name','email','password','phone','avatar','is_active','last_login_at'];
 protected $hidden=['password','remember_token'];
 protected function casts():array{return ['password'=>'hashed','is_active'=>'boolean','last_login_at'=>'datetime'];}
 public function roles(){return $this->belongsToMany(Role::class)->withTimestamps();}
 public function guest(){return $this->hasOne(Guest::class);}
 public function hasRole(string $slug):bool{return $this->loadMissing('roles')->roles->contains('slug',$slug);}
 public function hasPermission(string $permission):bool{return $this->loadMissing('roles.permissions')->roles->contains(fn($role)=>$role->permissions->contains('slug',$permission));}
 public function hasAccess(string $permission):bool{return $this->is_active && ($this->hasRole('super_admin')||$this->hasPermission($permission));}
}
