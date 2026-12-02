<?php
namespace Database\Factories;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
class UserFactory extends Factory {public function definition():array{return ['name'=>'Test user','email'=>Str::uuid().'@hotel.test','password'=>Hash::make(Str::random(32)),'is_active'=>true];}}
