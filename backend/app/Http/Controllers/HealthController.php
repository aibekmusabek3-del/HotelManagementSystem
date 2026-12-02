<?php
namespace App\Http\Controllers;
use Illuminate\Support\Facades\DB;
class HealthController {
    public function __invoke() {
        try { DB::select('SELECT 1'); }
        catch (\Throwable $e) { return response()->json(['success'=>false,'application'=>'Hotel Management System','database'=>'unavailable'],503); }
        return response()->json(['success'=>true,'application'=>'Hotel Management System','database'=>'ok']);
    }
}
