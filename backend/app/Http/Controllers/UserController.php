<?php
namespace App\Http\Controllers;
use App\Models\{User,Role};
use App\Http\Resources\UserResource;
use App\Http\Requests\UserRequest;
use Illuminate\Http\Request;
use App\Services\UserService;
class UserController {
 public function index(){return UserResource::collection(User::with('roles.permissions')->orderBy('id')->paginate(25));}
 public function show(User $user){return new UserResource($user->load('roles.permissions'));}
 public function store(UserRequest $r,UserService $s){return new UserResource($s->save(new User,$r->validated(),$r->user()));}
 public function update(UserRequest $r,User $user,UserService $s){return new UserResource($s->save($user,$r->validated(),$r->user()));}
 public function roles(){return Role::with('permissions')->get();}
}
