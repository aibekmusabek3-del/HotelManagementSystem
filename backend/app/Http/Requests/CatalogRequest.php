<?php
namespace App\Http\Requests;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
class CatalogRequest extends FormRequest {
 public function authorize():bool{return $this->user()->hasAccess($this->route('catalog')==='services'?'services.manage':'rooms.manage');}
 public function rules():array{$id=$this->route('id');return match($this->route('catalog')){
 'floors'=>['number'=>['required','integer','min:0','max:100',Rule::unique('floors')->ignore($id)],'name'=>'required|string|max:100'],
 'room-types'=>['name'=>['required','string','max:100',Rule::unique('room_types')->ignore($id)],'capacity'=>'required|integer|min:1|max:20','features'=>'nullable|string|max:2000','nightly_price'=>['required','string','regex:/^\d{1,10}(\.\d{1,2})?$/','gt:0']],
 'rooms'=>['number'=>['required','string','max:10',Rule::unique('rooms')->ignore($id)],'floor_id'=>'required|exists:floors,id','room_type_id'=>'required|exists:room_types,id','notes'=>'nullable|string|max:2000','status'=>'sometimes|in:available,out_of_service,occupied,cleaning,maintenance'],
 'services'=>['name'=>['required','string','max:100',Rule::unique('services')->ignore($id)],'price'=>['required','string','regex:/^\d{1,10}(\.\d{1,2})?$/','gt:0'],'is_active'=>'required|boolean']};}
}
