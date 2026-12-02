<?php
namespace App\Http\Requests;
use Illuminate\Foundation\Http\FormRequest;
class ReportRequest extends FormRequest {public function authorize():bool{return $this->user()->hasAccess('reports.view');}public function rules():array{return ['from'=>'required|date_format:Y-m-d','to'=>'required|date_format:Y-m-d|after:from','floor_id'=>'nullable|exists:floors,id','format'=>'sometimes|in:csv,xlsx'];}public function filters():array{$d=$this->validated();abort_if(\Carbon\CarbonImmutable::parse($d['from'])->diffInDays($d['to'])>366,422,'Максимум 366 дней');unset($d['format']);return $d;}}
