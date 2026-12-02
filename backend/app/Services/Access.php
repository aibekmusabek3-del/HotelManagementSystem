<?php
namespace App\Services;
use App\Models\{User,Booking,HousekeepingTask};
class Access {
 public static function booking(User $u,Booking $b):void{\Illuminate\Support\Facades\Gate::forUser($u)->authorize('view',$b);}
 public static function task(User $u,HousekeepingTask $t):void{\Illuminate\Support\Facades\Gate::forUser($u)->authorize('view',$t);}
}
