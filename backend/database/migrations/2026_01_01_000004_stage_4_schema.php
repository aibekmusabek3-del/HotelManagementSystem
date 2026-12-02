<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {
  Schema::create('guests',function(Blueprint $t){$t->id();$t->foreignId('user_id')->nullable()->unique()->constrained()->restrictOnDelete();$t->string('first_name',100);$t->string('last_name',100);$t->string('email')->nullable()->index();$t->string('phone',30)->nullable()->index();$t->string('document_type',30)->nullable();$t->string('document_number',100)->nullable();$t->text('preferences')->nullable();$t->text('notes')->nullable();$t->timestamps();$t->softDeletes();$t->index(['last_name','first_name']);});
 }
 public function down(): void { foreach(['guests'] as $table) Schema::dropIfExists($table); }
};
