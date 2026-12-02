<?php
namespace App\Http\Requests;
use Illuminate\Foundation\Http\FormRequest;
class TaskRequest extends FormRequest {public function authorize():bool{return $this->user()->hasAccess('tasks.manage');}public function rules():array{return ['room_id'=>'required|exists:rooms,id','assignee_id'=>'nullable|exists:users,id','type'=>'required|in:checkout_cleaning,scheduled_cleaning,inspection,maintenance,repair','priority'=>'required|in:low,normal,high,urgent','notes'=>'nullable|string|max:2000'];}}
