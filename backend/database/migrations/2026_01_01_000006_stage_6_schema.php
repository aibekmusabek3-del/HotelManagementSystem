<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {
  Schema::create('stays',function(Blueprint $t){$t->id();$t->foreignId('booking_id')->unique()->constrained()->restrictOnDelete();$t->timestamp('checked_in_at');$t->foreignId('checked_in_by')->constrained('users')->restrictOnDelete();$t->timestamp('checked_out_at')->nullable();$t->foreignId('checked_out_by')->nullable()->constrained('users')->restrictOnDelete();$t->timestamps();});
 }
 public function down(): void { foreach(['stays'] as $table) Schema::dropIfExists($table); }
};
