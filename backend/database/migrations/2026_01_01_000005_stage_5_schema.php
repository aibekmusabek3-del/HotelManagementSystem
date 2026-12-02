<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {
  Schema::create('bookings',function(Blueprint $t){$t->id();$t->foreignId('guest_id')->constrained()->restrictOnDelete();$t->foreignId('room_id')->constrained()->restrictOnDelete();$t->date('check_in');$t->date('check_out');$t->unsignedInteger('guests_count');$t->decimal('nightly_price',12,2);$t->decimal('total_amount',12,2);$t->string('status',30)->default('pending');$t->timestamps();$t->index(['room_id','status','check_in','check_out']);$t->index(['status','check_in']);});
 }
 public function down(): void { foreach(['bookings'] as $table) Schema::dropIfExists($table); }
};
