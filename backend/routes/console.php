<?php
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use App\Models\{User,Role,Permission};
use Database\Seeders\DatabaseSeeder;
Artisan::command('hotel:admin {email} {name}', function(){
    $password=$this->secret('Password (at least 12 characters)');
    if(!filter_var($this->argument('email'),FILTER_VALIDATE_EMAIL)||!is_string($password)||strlen($password)<12){$this->error('Invalid email or password');return 1;}
    DB::transaction(function()use($password){
        $all=array_unique(array_merge(['profile.view'],...array_values(DatabaseSeeder::MATRIX)));
        foreach($all as $slug)if($slug!=='*')Permission::firstOrCreate(['slug'=>$slug],['name'=>$slug]);
        foreach(DatabaseSeeder::MATRIX as $slug=>$permissions){$r=Role::firstOrCreate(['slug'=>$slug],['name'=>$slug]);$r->permissions()->sync(Permission::whereIn('slug',array_merge(['profile.view'],$permissions))->pluck('id'));}
        $user=User::create(['name'=>$this->argument('name'),'email'=>$this->argument('email'),'password'=>$password,'is_active'=>true]);
        $user->roles()->attach(Role::where('slug','super_admin')->firstOrFail()->id);
    });$this->info('Administrator created');return 0;
})->purpose('Create the first administrator without demo data');
