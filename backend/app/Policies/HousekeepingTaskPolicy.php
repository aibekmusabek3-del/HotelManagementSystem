<?php
namespace App\Policies;
use App\Models\{User,HousekeepingTask};
class HousekeepingTaskPolicy {public function view(User $u,HousekeepingTask $t):bool{return $u->is_active&&($u->hasAccess('tasks.manage')||($u->hasAccess('tasks.own')&&$t->assignee_id===$u->id));}}
