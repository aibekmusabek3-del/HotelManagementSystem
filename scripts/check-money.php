<?php
require __DIR__.'/../backend/app/Services/Money.php';
use App\Services\Money;
$cases=[['0.10',10],['0.20',20],['0.01',1],['1',100],['-1.01',-101],['9999999999.99',999999999999]];
foreach($cases as [$text,$cents]){if(Money::cents($text)!==$cents||Money::cents(Money::decimal($cents))!==$cents)throw new RuntimeException('Exact money assertion failed: '.$text);}
if(Money::decimal(Money::cents('0.10')+Money::cents('0.20'))!=='0.30')throw new RuntimeException('Addition failed');
if(Money::decimal(Money::cents('100.10')-Money::cents('0.10'))!=='100.00')throw new RuntimeException('Refund failed');
try{Money::cents('1.001');throw new RuntimeException('Precision validation failed');}catch(InvalidArgumentException $expected){}
echo "PASS: 9 exact-decimal assertions\n";
