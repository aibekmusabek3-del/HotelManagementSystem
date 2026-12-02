<?php
namespace App\Services;
use App\Models\{ReportExport,User};
use App\Jobs\ExportReport;
use Illuminate\Support\Facades\DB;
class ReportExportService {
 public function create(User $u,array $filters,string $format):ReportExport{return DB::transaction(function()use($u,$filters,$format){$e=ReportExport::create(['user_id'=>$u->id,'filters'=>$filters,'format'=>$format,'status'=>'pending']);ExportReport::dispatch($e->id)->afterCommit();return $e;});}
}
