<?php
use App\Services\Money;
it('represents decimal money exactly',function(){expect(Money::cents('0.10')+Money::cents('0.20'))->toBe(30);expect(Money::decimal(30))->toBe('0.30');expect(Money::cents('9999999999.99'))->toBe(999999999999);expect(Money::decimal(-101))->toBe('-1.01');});
it('rejects excess decimal precision',function(){Money::cents('1.001');})->throws(InvalidArgumentException::class);
