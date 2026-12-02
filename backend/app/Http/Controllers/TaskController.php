<?php
namespace App\Http\Controllers;
use App\Models\{HousekeepingTask,User};
use App\Services\{Access,TaskService};
use App\Http\Requests\TaskRequest;
use Illuminate\Http\Request;
class TaskController {
 public function index(Request $r){$d=$r->validate(['floor_id'=>'nullable|integer','room_id'=>'nullable|integer','status'=>'nullable|string']);return HousekeepingTask::with('room.floor','assignee:id,name')->when(!$r->user()->hasAccess('tasks.manage'),fn($q)=>$q->where('assignee_id',$r->user()->id))->when($d['floor_id']??null,fn($q,$v)=>$q->whereHas('room',fn($x)=>$x->where('floor_id',$v)))->when($d['room_id']??null,fn($q,$v)=>$q->where('room_id',$v))->when($d['status']??null,fn($q,$v)=>$q->where('status',$v))->latest('id')->paginate(25);}
 public function show(Request $r,HousekeepingTask $task){Access::task($r->user(),$task);return $task->load('room','assignee:id,name');}
 public function store(TaskRequest $r,TaskService $s){return response()->json($s->create($r->validated(),$r->user()),201);}
 public function assign(Request $r,HousekeepingTask $task,TaskService $s){return $s->assign($task,$r->validate(['assignee_id'=>'required|exists:users,id'])['assignee_id'],$r->user());}
 public function status(Request $r,HousekeepingTask $task,TaskService $s){return $s->transition($task,$r->validate(['status'=>'required|in:in_progress,completed,cancelled'])['status'],$r->user());}
 public function assignees(){return User::where('is_active',true)->whereHas('roles',fn($q)=>$q->where('slug','housekeeping'))->get(['id','name']);}
}
