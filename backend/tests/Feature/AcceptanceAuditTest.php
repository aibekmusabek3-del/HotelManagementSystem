<?php

use App\Jobs\SendBookingConfirmation;
use App\Models\{Booking, Floor, Guest, History, HousekeepingTask, Payment, Room, RoomType, User};
use App\Services\{BookingService, FinanceService};
use Database\Seeders\DatabaseSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\{Cache, DB, Mail, Queue};
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

beforeEach(function () {
    config(['hotel.demo_password' => Str::random(24)]);
    Queue::fake();
    $this->seed(DatabaseSeeder::class);
    $this->admin = User::where('email', 'admin@hotel.test')->firstOrFail();
    $this->guest = User::where('email', 'guest@hotel.test')->firstOrFail();
    $this->room = Room::where('number', '104')->firstOrFail();
    $this->payload = ['guest_id' => $this->guest->guest->id, 'room_id' => $this->room->id,
        'check_in' => today()->toDateString(), 'check_out' => today()->addDays(2)->toDateString(), 'guests_count' => 1];
});

it('enforces role permissions for all seven demo roles', function () {
    $checks = [
        'super_admin' => [200,200,200,200,200,200],
        'admin' => [200,200,200,200,200,200],
        'manager' => [403,200,200,200,200,200],
        'receptionist' => [403,200,200,200,403,200],
        'housekeeping' => [403,403,403,403,403,200],
        'accountant' => [403,200,403,200,200,403],
        'guest' => [403,200,403,200,403,403],
    ];
    $routes = ['users','rooms','guests','bookings','reports?from='.today()->toDateString().'&to='.today()->addDays(2)->toDateString(),'tasks'];
    foreach ($checks as $role => $expected) {
        $u = User::where('email', $role.'@hotel.test')->firstOrFail();
        expect($u->hasRole($role))->toBeTrue();
        foreach (\App\Models\Permission::pluck('slug') as $permission) {
            $allowed=$role==='super_admin'||$permission==='profile.view'||in_array($permission,DatabaseSeeder::MATRIX[$role],true);
            expect($u->hasAccess($permission))->toBe($allowed);
        }
        $this->app['auth']->forgetGuards();
        $this->actingAs($u, 'web')->getJson('/api/v1/me')->assertOk()->assertJsonPath('data.roles.0',$role);
        foreach ($routes as $i => $route) $this->getJson('/api/v1/'.$route)->assertStatus($expected[$i]);
        if (in_array($role,['super_admin','admin','manager','accountant'],true)) {
            $this->getJson('/api/v1/'.$routes[4])->assertJsonStructure(['adr','revpar','room_revenue','debt']);
        }
    }
});

it('restricts staff creation and super administrator assignment', function () {
    $data = ['name'=>'Audit Staff','email'=>'audit-staff@hotel.test','password'=>Str::random(24),'is_active'=>true,'roles'=>['receptionist']];
    $this->actingAs($this->guest)->postJson('/api/v1/users',$data)->assertForbidden();
    $this->actingAs($this->admin)->postJson('/api/v1/users',array_replace($data,['roles'=>['super_admin']]))->assertForbidden();
    $created = $this->postJson('/api/v1/users',$data)->assertSuccessful()->assertJsonPath('data.roles.0','receptionist')->json('data');
    $data['roles']=['housekeeping'];unset($data['password']);
    $this->putJson('/api/v1/users/'.$created['id'],$data)->assertOk()->assertJsonPath('data.roles.0','housekeeping');
    expect(User::findOrFail($created['id'])->hasAccess('tasks.own'))->toBeTrue();
});

it('performs complete catalog CRUD and invalidates cached dictionaries', function () {
    $this->actingAs($this->admin);
    $this->getJson('/api/v1/floors')->assertOk();
    expect(Cache::has('catalog:floors'))->toBeTrue();
    $floor = $this->postJson('/api/v1/floors',['number'=>6,'name'=>'Audit floor'])->assertCreated()->json();
    expect(Cache::has('catalog:floors'))->toBeFalse();
    $this->getJson('/api/v1/floors')->assertJsonFragment(['name'=>'Audit floor']);
    $this->putJson('/api/v1/floors/'.$floor['id'],['number'=>6,'name'=>'Audit changed'])->assertOk();
    $this->getJson('/api/v1/floors')->assertJsonFragment(['name'=>'Audit changed']);
    $typeData=['name'=>'Audit type','capacity'=>2,'features'=>'Wi-Fi','nightly_price'=>'12345.67'];
    $this->getJson('/api/v1/room-types')->assertOk();
    $type=$this->postJson('/api/v1/room-types',$typeData)->assertCreated()->json();
    $this->putJson('/api/v1/room-types/'.$type['id'],array_replace($typeData,['capacity'=>3]))->assertOk()->assertJsonPath('capacity',3);
    // Seed starts at the documented limit of 100; free an unused test room first.
    $this->deleteJson('/api/v1/rooms/'.Room::where('number','520')->value('id'))->assertNoContent();
    $roomData=['number'=>'601','floor_id'=>$floor['id'],'room_type_id'=>$type['id'],'status'=>'available'];
    $room=$this->postJson('/api/v1/rooms',$roomData)->assertCreated()->json();
    $this->getJson('/api/v1/rooms/'.$room['id'])->assertOk()->assertJsonPath('number','601');
    $this->postJson('/api/v1/rooms',$roomData)->assertUnprocessable();
    $this->putJson('/api/v1/rooms/'.$room['id'],array_replace($roomData,['status'=>'out_of_service']))->assertOk()->assertJsonPath('status','out_of_service');
    $this->getJson('/api/v1/rooms?floor_id='.$floor['id'].'&room_type_id='.$type['id'].'&status=out_of_service&search=601')->assertOk()->assertJsonCount(1,'data')->assertJsonPath('data.0.id',$room['id']);
    $this->getJson('/api/v1/rooms?floor_id='.$floor['id'].'&status=available')->assertJsonCount(0,'data');
    $this->deleteJson('/api/v1/floors/'.$floor['id'])->assertUnprocessable();
    $this->deleteJson('/api/v1/rooms/'.$room['id'])->assertNoContent();
    $this->deleteJson('/api/v1/room-types/'.$type['id'])->assertNoContent();
    $this->deleteJson('/api/v1/floors/'.$floor['id'])->assertNoContent();
    $this->getJson('/api/v1/floors/'.$floor['id'])->assertNotFound();
    expect(Room::count())->toBe(99);
});

it('creates searches edits and archives guests while protecting private data', function () {
    $this->actingAs($this->admin);
    $d=['first_name'=>'AuditFirst','last_name'=>'AuditLast','phone'=>'+77001234567','email'=>'audit-guest@hotel.test','document_type'=>'passport','document_number'=>'AUDIT123','notes'=>'private'];
    $id=$this->postJson('/api/v1/guests',$d)->assertCreated()->json('data.id');
    foreach (['AuditFirst','AuditLast','77001234567','audit-guest@hotel.test'] as $term)
        $this->getJson('/api/v1/guests?search='.urlencode($term))->assertOk()->assertJsonPath('data.0.id',$id);
    $this->getJson('/api/v1/guests/'.$id)->assertJsonPath('data.document_number','AUDIT123')->assertJsonPath('data.notes','private');
    $this->putJson('/api/v1/guests/'.$id,array_replace($d,['first_name'=>'Changed']))->assertOk()->assertJsonPath('data.first_name','Changed');
    $manager=User::where('email','manager@hotel.test')->firstOrFail();
    $this->actingAs($manager)->getJson('/api/v1/guests/'.$id)->assertOk()->assertJsonMissingPath('data.document_number');
    $this->putJson('/api/v1/guests/'.$id,$d)->assertForbidden();
    // The document and notes permissions are independent even on a custom role matrix.
    $role=$manager->roles()->firstOrFail();
    $role->permissions()->detach(\App\Models\Permission::where('slug','guests.notes')->value('id'));
    $this->actingAs($manager->fresh())->getJson('/api/v1/guests/'.$id)->assertOk()->assertJsonMissingPath('data.notes');
    $this->putJson('/api/v1/guests/'.$id,['first_name'=>'Changed','last_name'=>'AuditLast','notes'=>'forbidden'])->assertForbidden();
    $this->actingAs($this->admin)->deleteJson('/api/v1/guests/'.$id)->assertNoContent();
    $this->getJson('/api/v1/guests/'.$id)->assertNotFound();
    $this->assertSoftDeleted('guests',['id'=>$id]);
    $this->deleteJson('/api/v1/guests/'.$this->guest->guest->id)->assertUnprocessable();
});

it('records staff and actual stay in guest history and controls debt override', function () {
    $b=(new BookingService)->create($this->payload,$this->admin);
    $this->actingAs($this->admin)->patchJson('/api/v1/bookings/'.$b->id.'/status',['status'=>'confirmed'])->assertOk();
    $receptionist=User::where('email','receptionist@hotel.test')->firstOrFail();
    $this->actingAs($receptionist)->postJson('/api/v1/bookings/'.$b->id.'/check-in')->assertCreated();
    $stay=$b->stay()->firstOrFail();
    expect($stay->checked_in_by)->toBe($receptionist->id);
    expect($stay->checked_in_at)->not->toBeNull();
    $this->postJson('/api/v1/bookings/'.$b->id.'/check-out',['reason'=>'Audit'])->assertUnprocessable();
    $this->actingAs($this->admin)->postJson('/api/v1/bookings/'.$b->id.'/check-out',['reason'=>'Audit debt exception'])->assertOk();
    $stay->refresh();expect($stay->checked_out_by)->toBe($this->admin->id);expect($stay->checked_out_at)->not->toBeNull();
    $this->assertDatabaseHas('histories',['entity_type'=>'booking','entity_id'=>$b->id,'event'=>'debt_override','actor_id'=>$this->admin->id]);
    $history=$this->getJson('/api/v1/guests/'.$b->guest_id.'/history')->assertOk()->json('data');
    $row=collect($history)->firstWhere('id',$b->id);expect($row['stay']['checked_out_by'])->toBe($this->admin->id);
});

it('handles no show and permits booking future dates for rooms being cleaned', function () {
    $this->actingAs($this->admin);
    $b=$this->postJson('/api/v1/bookings',$this->payload)->assertCreated()->json();
    $this->patchJson('/api/v1/bookings/'.$b['id'].'/status',['status'=>'no_show'])->assertUnprocessable();
    $this->patchJson('/api/v1/bookings/'.$b['id'].'/status',['status'=>'confirmed'])->assertOk();
    $this->patchJson('/api/v1/bookings/'.$b['id'].'/status',['status'=>'no_show'])->assertOk()->assertJsonPath('status','no_show');
    $this->postJson('/api/v1/bookings',$this->payload)->assertCreated();
    $clean=Room::where('number','103')->firstOrFail();expect($clean->status)->toBe('cleaning');
    $this->postJson('/api/v1/bookings',array_replace($this->payload,['room_id'=>$clean->id]))->assertCreated();
    $this->assertDatabaseHas('histories',['entity_type'=>'booking','entity_id'=>$b['id'],'event'=>'status']);
});

it('accounts for all payment methods and excludes failed payments', function () {
    $b=(new BookingService)->create($this->payload,$this->admin);$this->actingAs($this->admin);
    foreach (['cash','card','transfer'] as $method) {
        $this->withHeader('Idempotency-Key','audit-paid-'.$method)->postJson('/api/v1/bookings/'.$b->id.'/payments',['amount'=>'10.20','method'=>$method])->assertCreated()->assertJsonPath('method',$method)->assertJsonPath('status','paid');
    }
    $p=$this->withHeader('Idempotency-Key','audit-failed-transfer')->postJson('/api/v1/bookings/'.$b->id.'/payments',['amount'=>'100.00','method'=>'transfer','status'=>'pending'])->assertCreated()->json();
    $secret=Str::random(32);config(['services.payment.webhook_secret'=>$secret]);
    $body=json_encode(['payment_id'=>$p['id'],'status'=>'failed']);
    $headers=['CONTENT_TYPE'=>'application/json','HTTP_ACCEPT'=>'application/json','HTTP_X_SIGNATURE'=>hash_hmac('sha256',$body,$secret)];
    $this->call('POST','/api/v1/payments/webhook',[],[],[],$headers,$body)->assertOk();
    $this->call('POST','/api/v1/payments/webhook',[],[],[],$headers,$body)->assertOk();
    expect(Payment::findOrFail($p['id'])->status)->toBe('failed');
    expect((new FinanceService)->balance($b)['paid'])->toBe('30.60');
    expect(History::where('entity_type','payment')->where('entity_id',$p['id'])->count())->toBe(2);
});

it('assigns filters starts completes and cancels tasks with ownership checks', function () {
    $this->actingAs($this->admin);
    $d=['room_id'=>$this->room->id,'type'=>'inspection','priority'=>'normal'];
    $id=$this->postJson('/api/v1/tasks',$d)->assertCreated()->assertJsonPath('status','pending')->json('id');
    $cleaner=User::where('email','housekeeping@hotel.test')->firstOrFail();
    $this->patchJson('/api/v1/tasks/'.$id.'/assign',['assignee_id'=>$this->guest->id])->assertUnprocessable();
    $this->patchJson('/api/v1/tasks/'.$id.'/assign',['assignee_id'=>$cleaner->id])->assertOk()->assertJsonPath('status','assigned');
    $this->getJson('/api/v1/tasks?floor_id='.$this->room->floor_id.'&room_id='.$this->room->id)->assertOk()->assertJsonCount(1,'data')->assertJsonPath('data.0.id',$id);
    $other=$this->postJson('/api/v1/tasks',$d)->assertCreated()->json('id');
    $this->actingAs($cleaner)->patchJson('/api/v1/tasks/'.$other.'/status',['status'=>'cancelled'])->assertForbidden();
    $this->getJson('/api/v1/tasks?room_id='.$this->room->id)->assertOk()->assertJsonCount(1,'data');
    $this->patchJson('/api/v1/tasks/'.$id.'/status',['status'=>'in_progress'])->assertOk();
    expect(HousekeepingTask::findOrFail($id)->started_at)->not->toBeNull();
    $this->patchJson('/api/v1/tasks/'.$id.'/status',['status'=>'completed'])->assertOk();
    expect(HousekeepingTask::findOrFail($id)->completed_at)->not->toBeNull();
    expect($this->room->fresh()->status)->toBe('cleaning');
    $this->actingAs($this->admin)->patchJson('/api/v1/tasks/'.$other.'/status',['status'=>'cancelled'])->assertOk();
    expect($this->room->fresh()->status)->toBe('available');
});

it('filters reports and excludes out of service inventory from available nights', function () {
    $this->actingAs($this->admin);
    $floor=Floor::where('number',1)->firstOrFail();
    $d=['number'=>$this->room->number,'floor_id'=>$floor->id,'room_type_id'=>$this->room->room_type_id,'status'=>'out_of_service'];
    $this->putJson('/api/v1/rooms/'.$this->room->id,$d)->assertOk();
    $q='?from='.today()->toDateString().'&to='.today()->addDays(2)->toDateString();
    $this->getJson('/api/v1/reports'.$q.'&floor_id='.$floor->id)->assertOk()->assertJsonPath('available_nights',38)->assertJsonPath('room_nights',2)->assertJsonPath('average_stay','2.00')->assertJsonPath('room_revenue','36000.00')->assertJsonPath('adr','18000.00')->assertJsonPath('revpar','947.37');
    $this->getJson('/api/v1/reports'.$q.'&floor_id='.Floor::where('number',5)->value('id'))->assertOk()->assertJsonPath('room_nights',0)->assertJsonPath('available_nights',40);
});

it('prevents SQL updates and deletes of immutable history', function () {
    $id=History::query()->firstOrFail()->id;
    expect(fn()=>DB::table('histories')->where('id',$id)->update(['event'=>'tamper']))->toThrow(QueryException::class,'History is immutable');
    expect(fn()=>DB::table('histories')->where('id',$id)->delete())->toThrow(QueryException::class,'History is immutable');
    expect(History::find($id))->not->toBeNull();
});

it('renders confirmation notification only for confirmed bookings', function () {
    $b=(new BookingService)->create($this->payload,$this->admin);
    Mail::shouldReceive('raw')->once()->withArgs(fn($body,$callback)=>str_contains($body,'Бронирование №'.$b->id)&&is_callable($callback));
    (new SendBookingConfirmation($b->id))->handle(); // pending: no mail
    (new BookingService)->transition($b,'confirmed',$this->admin);
    (new SendBookingConfirmation($b->id))->handle();
    (new BookingService)->transition($b,'cancelled',$this->admin);
    (new SendBookingConfirmation($b->id))->handle();
});

it('does not repeat role queries per guest resource in a list', function () {
    $this->actingAs($this->admin);
    for($i=0;$i<20;$i++) Guest::create(['first_name'=>'Audit','last_name'=>'Guest'.$i]);
    DB::flushQueryLog();DB::enableQueryLog();
    try {
        $this->getJson('/api/v1/guests')->assertOk()->assertJsonCount(22,'data');
        $queries=collect(DB::getQueryLog())->filter(fn($q)=>str_contains(strtolower($q['query']),'role_user')||str_contains(strtolower($q['query']),'permission_role'));
        expect($queries->count())->toBeLessThanOrEqual(4);
    } finally {DB::disableQueryLog();DB::flushQueryLog();}
});
