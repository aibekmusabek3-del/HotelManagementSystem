<?php
namespace App\Http\Requests;
use Illuminate\Foundation\Http\FormRequest;
class PaymentRequest extends FormRequest {public function authorize():bool{return $this->user()->hasAccess('payments.create');} public function rules():array{return ['amount'=>['required','string','regex:/^\d{1,10}(\.\d{1,2})?$/','gt:0'],'method'=>'required|in:cash,card,transfer','status'=>'sometimes|in:paid,pending'];}}
