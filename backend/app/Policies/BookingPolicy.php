<?php
namespace App\Policies;
use App\Models\{User,Booking};
class BookingPolicy {public function view(User $u,Booking $b):bool{return $u->is_active&&($u->hasAccess('bookings.manage')||$u->hasAccess('payments.view')||($u->hasAccess('bookings.own')&&$b->guest()->where('user_id',$u->id)->exists()));}}
