<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
return new class extends Migration {
 public function up():void{
  DB::unprepared("CREATE TRIGGER histories_no_update BEFORE UPDATE ON histories FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'History is immutable'");
  DB::unprepared("CREATE TRIGGER histories_no_delete BEFORE DELETE ON histories FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'History is immutable'");
 }
 public function down():void{DB::unprepared('DROP TRIGGER IF EXISTS histories_no_update');DB::unprepared('DROP TRIGGER IF EXISTS histories_no_delete');}
};
