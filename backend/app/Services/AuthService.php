<?php
namespace App\Services;
use App\Models\{User,Role,Guest};
use Illuminate\Support\Facades\{DB,Auth};
use Illuminate\Validation\ValidationException;
class AuthService {
 public function register(array $data):User{return DB::transaction(function()use($data){$u=User::create($data);$u->roles()->attach(Role::where('slug','guest')->firstOrFail()->id);$parts=explode(' ',trim($u->name),2);Guest::create(['user_id'=>$u->id,'first_name'=>$parts[0],'last_name'=>$parts[1]??$parts[0],'email'=>$u->email,'phone'=>$u->phone]);return $u;});}
 public function login(array $data):User{if(!Auth::guard('web')->attempt($data+['is_active'=>true]))throw ValidationException::withMessages(['email'=>'Неверные данные или аккаунт отключён']);$u=Auth::guard('web')->user();$u->update(['last_login_at'=>now()]);return $u;}
}
