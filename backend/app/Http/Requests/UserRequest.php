<?php
namespace App\Http\Requests;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
class UserRequest extends FormRequest {public function authorize():bool{return $this->user()->hasAccess('users.manage');}public function rules():array{return ['name'=>'required|string|max:100','email'=>['required','email',Rule::unique('users')->ignore($this->route('user')?->id)],'phone'=>'nullable|string|max:30','avatar'=>'nullable|url|max:255','password'=>($this->isMethod('POST')?'required':'sometimes').'|string|min:12|max:255','is_active'=>'required|boolean','roles'=>'required|array|min:1','roles.*'=>'exists:roles,slug'];}}
