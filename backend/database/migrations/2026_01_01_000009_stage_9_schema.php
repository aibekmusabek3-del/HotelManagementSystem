<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {
  Schema::create('report_exports',function(Blueprint $t){$t->id();$t->foreignId('user_id')->constrained()->restrictOnDelete();$t->json('filters');$t->string('format',10);$t->string('status',20)->default('pending');$t->string('path')->nullable();$t->timestamps();});
 }
 public function down(): void { foreach(['report_exports'] as $table) Schema::dropIfExists($table); }
};
