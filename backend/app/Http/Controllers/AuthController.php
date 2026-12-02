<?php
namespace App\Http\Controllers;
use App\Http\Requests\{LoginRequest,RegisterRequest};
use App\Http\Resources\UserResource;
use App\Services\AuthService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
class AuthController {
 public function login(LoginRequest $r,AuthService $s){abort_unless($r->hasSession(),419);$u=$s->login($r->validated());$r->session()->regenerate();return new UserResource($u->load('roles.permissions'));}
 public function register(RegisterRequest $r,AuthService $s){abort_unless($r->hasSession(),419);$u=$s->register($r->validated());Auth::guard('web')->login($u);$r->session()->regenerate();$u->update(['last_login_at'=>now()]);return (new UserResource($u->load('roles.permissions')))->response()->setStatusCode(201);}
 public function me(Request $r){abort_unless($r->user()->is_active,403);return new UserResource($r->user()->load('roles.permissions'));}
 public function logout(Request $r){Auth::guard('web')->logout();$r->session()->invalidate();$r->session()->regenerateToken();return response()->noContent();}
}
