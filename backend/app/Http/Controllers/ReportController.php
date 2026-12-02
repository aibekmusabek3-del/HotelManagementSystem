<?php
namespace App\Http\Controllers;
use App\Http\Requests\ReportRequest;
use App\Models\ReportExport;
use App\Services\ReportExportService;
use App\Services\ReportService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
class ReportController {
 public function index(ReportRequest $r,ReportService $s){return $s->report($r->filters(),$r->user()->hasAccess('reports.finance'));}
 public function export(ReportRequest $r,ReportExportService $s){return response()->json($s->create($r->user(),$r->filters(),$r->validated('format','csv')),202);}
 public function exports(Request $r){return ReportExport::where('user_id',$r->user()->id)->latest('id')->paginate(25);}
 public function download(Request $r,ReportExport $export){abort_unless($export->user_id===$r->user()->id&&$r->user()->hasAccess('reports.finance'),403);abort_unless($export->status==='completed'&&$export->path,404);return Storage::download($export->path,'hotel-report.'.$export->format);}
}
