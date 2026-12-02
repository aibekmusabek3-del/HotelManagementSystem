<?php
namespace App\Services;
class Money {
 public static function cents(string|int $v):int { $s=(string)$v;if(!preg_match('/^(-?)(\d{1,15})(?:\.(\d{1,2}))?$/D',$s,$m)) throw new \InvalidArgumentException('Invalid monetary amount');return ($m[1]==='-'?-1:1)*((int)$m[2]*100+(int)str_pad($m[3]??'',2,'0')); }
 public static function decimal(int $c):string {return ($c<0?'-':'').intdiv(abs($c),100).'.'.str_pad((string)(abs($c)%100),2,'0',STR_PAD_LEFT);}
 public static function bounded(int $c):string {if(abs($c)>999999999999)throw \Illuminate\Validation\ValidationException::withMessages(['amount'=>'Сумма превышает допустимое значение']);return self::decimal($c);}
}
