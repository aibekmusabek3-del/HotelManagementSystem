<?php
namespace App\Services;
class LocalPaymentGateway implements PaymentGateway {
 public function verify(string $body,string $signature):bool{$secret=(string)config('services.payment.webhook_secret');return $secret!==''&&hash_equals(hash_hmac('sha256',$body,$secret),$signature);}
}
