<?php
namespace App\Http\Requests;
use Illuminate\Foundation\Http\FormRequest;
class RegisterRequest extends FormRequest {public function authorize():bool{return true;} public function rules():array{return ['name'=>'required|string|max:100','email'=>'required|email|max:255|unique:users,email','phone'=>'nullable|string|max:30','password'=>'required|string|min:12|max:255|confirmed'];}}
