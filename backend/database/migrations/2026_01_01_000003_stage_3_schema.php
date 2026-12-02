<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {
  Schema::create('floors',function(Blueprint $t){$t->id();$t->integer('number')->unique();$t->string('name');$t->timestamps();});
  Schema::create('room_types',function(Blueprint $t){$t->id();$t->string('name')->unique();$t->unsignedInteger('capacity');$t->text('features')->nullable();$t->decimal('nightly_price',12,2);$t->timestamps();});
  Schema::create('rooms',function(Blueprint $t){$t->id();$t->foreignId('floor_id')->constrained()->restrictOnDelete();$t->foreignId('room_type_id')->constrained()->restrictOnDelete();$t->string('number',10)->unique();$t->string('status',30)->default('available');$t->text('notes')->nullable();$t->timestamps();$t->index(['floor_id','status']);$t->index(['room_type_id','status']);});
  Schema::create('histories',function(Blueprint $t){$t->id();$t->string('entity_type',30);$t->unsignedBigInteger('entity_id');$t->string('event',50);$t->foreignId('actor_id')->nullable()->constrained('users')->restrictOnDelete();$t->json('data');$t->timestamp('created_at')->useCurrent();$t->index(['entity_type','entity_id','id']);});
 }
 public function down(): void { foreach(['histories','rooms','room_types','floors'] as $table) Schema::dropIfExists($table); }
};
