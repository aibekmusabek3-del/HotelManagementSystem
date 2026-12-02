<?php
namespace App\Services;
interface PaymentGateway {public function verify(string $body,string $signature):bool;}
