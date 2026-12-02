<?php
namespace Database\Seeders;
use App\Models\{User,Role,Permission,Floor,RoomType,Room,Guest,Booking,Service};
use App\Services\{Audit,BookingService,FinanceService,TaskService};
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
class DatabaseSeeder extends Seeder {
 public const MATRIX=[
 'super_admin'=>['*'],
 'admin'=>['users.manage','rooms.view','rooms.manage','guests.view','guests.manage','guests.documents','guests.notes','bookings.view','bookings.manage','bookings.create','bookings.status','stays.manage','stays.override_debt','payments.view','payments.create','payments.refund','services.manage','tasks.view','tasks.manage','tasks.update','reports.view','reports.finance','reports.export'],
 'manager'=>['rooms.view','rooms.manage','guests.view','guests.manage','guests.notes','bookings.view','bookings.manage','bookings.create','bookings.status','stays.manage','stays.override_debt','payments.view','payments.create','payments.refund','services.manage','tasks.view','tasks.manage','tasks.update','reports.view','reports.finance','reports.export'],
 'receptionist'=>['rooms.view','guests.view','guests.manage','guests.documents','guests.notes','bookings.view','bookings.manage','bookings.create','bookings.status','stays.manage','payments.view','payments.create','tasks.view','tasks.manage','tasks.update'],
 'housekeeping'=>['tasks.view','tasks.own','tasks.update'],
 'accountant'=>['bookings.view','payments.view','payments.create','payments.refund','services.manage','reports.view','reports.finance','reports.export','rooms.view'],
 'guest'=>['rooms.view','bookings.view','bookings.create','bookings.own','bookings.status']];
 public function run():void{
  $password=(string)config('hotel.demo_password');if(strlen($password)<12)throw new \RuntimeException('DEMO_PASSWORD must contain at least 12 characters');if(!app()->environment(['local','testing']))throw new \RuntimeException('Demo seeding permitted only in local/testing');
  DB::transaction(function()use($password){$all=array_unique(array_merge(['profile.view'],...array_values(self::MATRIX)));foreach($all as $slug)if($slug!=='*')Permission::firstOrCreate(['slug'=>$slug],['name'=>$slug]);$users=[];foreach(self::MATRIX as $slug=>$perms){$role=Role::firstOrCreate(['slug'=>$slug],['name'=>$slug]);$role->permissions()->sync(Permission::whereIn('slug',array_merge(['profile.view'],$perms))->pluck('id'));$user=User::firstOrCreate(['email'=>$slug.'@hotel.test'],['name'=>$slug,'password'=>$password,'is_active'=>true]);$user->roles()->sync([$role->id]);$users[$slug]=$user;}
   $g=Guest::firstOrCreate(['user_id'=>$users['guest']->id],['first_name'=>'Демо','last_name'=>'Гость','email'=>'guest@hotel.test']);$g2=Guest::firstOrCreate(['email'=>'visitor@hotel.test'],['first_name'=>'Алия','last_name'=>'Серикова','phone'=>'+77000000000']);
   $types=[];foreach([['Стандарт',2,'18000.00'],['Комфорт',3,'26000.00'],['Люкс',4,'45000.00']] as [$n,$cap,$price])$types[]=RoomType::firstOrCreate(['name'=>$n],['capacity'=>$cap,'nightly_price'=>$price,'features'=>'Wi-Fi, душ']);
   for($f=1;$f<=5;$f++){$floor=Floor::firstOrCreate(['number'=>$f],['name'=>'Этаж '.$f]);for($i=1;$i<=20;$i++){$room=Room::firstOrCreate(['number'=>sprintf('%d%02d',$f,$i)],['floor_id'=>$floor->id,'room_type_id'=>$types[($i-1)%3]->id,'status'=>'available']);if($room->wasRecentlyCreated)Audit::record('room',$room->id,'created',['to'=>'available']);}}
   $service=Service::firstOrCreate(['name'=>'Завтрак'],['price'=>'3500.00','is_active'=>true]);Service::firstOrCreate(['name'=>'Прачечная'],['price'=>'2500.00','is_active'=>true]);
   if(!Booking::exists()){$actor=$users['admin'];$s=new BookingService;$b=$s->create(['guest_id'=>$g->id,'room_id'=>Room::where('number','101')->value('id'),'check_in'=>today()->toDateString(),'check_out'=>today()->addDays(2)->toDateString(),'guests_count'=>1],$actor);$s->transition($b,'confirmed',$actor);$fin=new FinanceService;$fin->charge($b,['service_id'=>$service->id,'quantity'=>1],$actor);$fin->pay($b,['amount'=>'10000.00','method'=>'cash'],$actor,'demo-payment-101');$s->create(['guest_id'=>$g2->id,'room_id'=>Room::where('number','102')->value('id'),'check_in'=>today()->addDay()->toDateString(),'check_out'=>today()->addDays(3)->toDateString(),'guests_count'=>2],$actor);(new TaskService)->create(['room_id'=>Room::where('number','103')->value('id'),'assignee_id'=>$users['housekeeping']->id,'type'=>'scheduled_cleaning','priority'=>'normal'],$actor);}
  });
 }
}
