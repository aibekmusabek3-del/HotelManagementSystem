<?php
namespace App\Jobs;
use App\Models\{ReportExport,User};
use App\Services\{ReportService,ReportFile};
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\{InteractsWithQueue,SerializesModels};
use Illuminate\Support\Facades\Storage;
class ExportReport implements ShouldQueue {
 use Dispatchable,InteractsWithQueue,Queueable,SerializesModels;
 public int $tries=3;
 public function __construct(public int $exportId){}
 public function handle(ReportService $service):void{$e=ReportExport::findOrFail($this->exportId);$u=User::findOrFail($e->user_id);if(!$u->hasAccess('reports.export')){$e->update(['status'=>'failed']);return;}$report=$service->report($e->filters,$u->hasAccess('reports.finance'));$path='exports/'.$e->id.'.'.$e->format;Storage::makeDirectory('exports');$rows=ReportFile::rows($report);if($e->format==='csv')ReportFile::csv($rows,Storage::path($path));else ReportFile::xlsx($rows,Storage::path($path));$e->update(['status'=>'completed','path'=>$path]);}
 public function failed(\Throwable $e):void{ReportExport::whereKey($this->exportId)->update(['status'=>'failed']);}
}
