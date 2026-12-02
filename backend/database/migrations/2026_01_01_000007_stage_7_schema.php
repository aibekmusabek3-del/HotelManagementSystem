<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {
  Schema::create('services',function(Blueprint $t){$t->id();$t->string('name')->unique();$t->decimal('price',12,2);$t->boolean('is_active')->default(true);$t->timestamps();});
  Schema::create('booking_services',function(Blueprint $t){$t->id();$t->foreignId('booking_id')->constrained()->restrictOnDelete();$t->foreignId('service_id')->constrained()->restrictOnDelete();$t->unsignedInteger('quantity');$t->decimal('unit_price',12,2);$t->decimal('total_amount',12,2);$t->timestamps();});
  Schema::create('payments',function(Blueprint $t){$t->id();$t->foreignId('booking_id')->constrained()->restrictOnDelete();$t->decimal('amount',12,2);$t->decimal('refunded_amount',12,2)->default(0);$t->string('currency',3)->default('KZT');$t->string('method',20);$t->string('status',30);$t->timestamp('paid_at')->nullable();$t->foreignId('created_by')->constrained('users')->restrictOnDelete();$t->string('idempotency_key',100)->unique();$t->timestamps();});
 }
 public function down(): void { foreach(['payments','booking_services','services'] as $table) Schema::dropIfExists($table); }
};
