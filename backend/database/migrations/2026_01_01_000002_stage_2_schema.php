<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {
  Schema::create('users',function(Blueprint $t){$t->id();$t->string('name');$t->string('email')->unique();$t->string('password');$t->string('phone',30)->nullable();$t->string('avatar')->nullable();$t->boolean('is_active')->default(true);$t->timestamp('last_login_at')->nullable();$t->rememberToken();$t->timestamps();});
  foreach(['roles','permissions'] as $name) Schema::create($name,function(Blueprint $t){$t->id();$t->string('slug')->unique();$t->string('name');$t->timestamps();});
  Schema::create('role_user',function(Blueprint $t){$t->foreignId('role_id')->constrained()->cascadeOnDelete();$t->foreignId('user_id')->constrained()->cascadeOnDelete();$t->primary(['role_id','user_id']);$t->timestamps();});
  Schema::create('permission_role',function(Blueprint $t){$t->foreignId('permission_id')->constrained()->cascadeOnDelete();$t->foreignId('role_id')->constrained()->cascadeOnDelete();$t->primary(['permission_id','role_id']);$t->timestamps();});
 }
 public function down(): void { foreach(['permission_role','role_user','permissions','roles','users'] as $table) Schema::dropIfExists($table); }
};
