<?php
namespace App\Http\Requests;
use Illuminate\Foundation\Http\FormRequest;
class BookingRequest extends FormRequest {public function authorize():bool{return $this->user()->hasAccess('bookings.create');}public function rules():array{return ['guest_id'=>$this->user()->hasAccess('bookings.manage')?'required|exists:guests,id':'prohibited','room_id'=>'required|exists:rooms,id','check_in'=>'required|date_format:Y-m-d|after_or_equal:today','check_out'=>'required|date_format:Y-m-d|after:check_in','guests_count'=>'required|integer|min:1|max:20'];}}
