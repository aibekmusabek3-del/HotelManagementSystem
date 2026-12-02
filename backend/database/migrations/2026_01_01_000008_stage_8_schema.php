<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {
  Schema::create('housekeeping_tasks',function(Blueprint $t){$t->id();$t->foreignId('room_id')->constrained()->restrictOnDelete();$t->foreignId('assignee_id')->nullable()->constrained('users')->restrictOnDelete();$t->string('type',30);$t->string('priority',20);$t->string('status',30);$t->timestamp('started_at')->nullable();$t->timestamp('completed_at')->nullable();$t->text('notes')->nullable();$t->timestamps();$t->index(['room_id','status']);$t->index(['assignee_id','status']);});
 }
 public function down(): void { foreach(['housekeeping_tasks'] as $table) Schema::dropIfExists($table); }
};
