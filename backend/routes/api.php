<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\{HealthController,AuthController,UserController,CatalogController,GuestController,BookingController,StayController,FinanceController,TaskController,ReportController};
Route::prefix('v1')->group(function(){
 Route::get('health',HealthController::class);
 Route::post('login',[AuthController::class,'login'])->middleware('throttle:5,1');
 Route::post('register',[AuthController::class,'register'])->middleware('throttle:5,1');
 Route::post('payments/webhook',[FinanceController::class,'webhook'])->middleware('throttle:60,1');
 Route::middleware(['auth:sanctum','permission:profile.view'])->group(function(){
  Route::get('me',[AuthController::class,'me']);Route::post('logout',[AuthController::class,'logout']);
  Route::apiResource('users',UserController::class)->except('destroy')->middleware('permission:users.manage');
  Route::get('roles',[UserController::class,'roles'])->middleware('permission:users.manage');
  Route::get('catalog/{catalog}',[CatalogController::class,'index'])->whereIn('catalog',['floors','room-types','rooms'])->middleware('permission:rooms.view');
  Route::get('catalog/{catalog}/{id}',[CatalogController::class,'show'])->whereIn('catalog',['floors','room-types','rooms'])->whereNumber('id')->middleware('permission:rooms.view');
  Route::post('catalog/{catalog}',[CatalogController::class,'store'])->whereIn('catalog',['floors','room-types','rooms'])->middleware('permission:rooms.manage');
  Route::put('catalog/{catalog}/{id}',[CatalogController::class,'update'])->whereIn('catalog',['floors','room-types','rooms'])->whereNumber('id')->middleware('permission:rooms.manage');
  Route::delete('catalog/{catalog}/{id}',[CatalogController::class,'destroy'])->whereIn('catalog',['floors','room-types','rooms'])->whereNumber('id')->middleware('permission:rooms.manage');
  // Direct rooms endpoint as in the specification.
  foreach(['rooms','floors','room-types'] as $catalog){
   Route::get($catalog,[CatalogController::class,'index'])->defaults('catalog',$catalog)->middleware('permission:rooms.view');
   Route::post($catalog,[CatalogController::class,'store'])->defaults('catalog',$catalog)->middleware('permission:rooms.manage');
   Route::get($catalog.'/{id}',[CatalogController::class,'show'])->defaults('catalog',$catalog)->whereNumber('id')->middleware('permission:rooms.view');
   Route::put($catalog.'/{id}',[CatalogController::class,'update'])->defaults('catalog',$catalog)->whereNumber('id')->middleware('permission:rooms.manage');
   Route::delete($catalog.'/{id}',[CatalogController::class,'destroy'])->defaults('catalog',$catalog)->whereNumber('id')->middleware('permission:rooms.manage');
  }
  Route::get('services',[CatalogController::class,'index'])->defaults('catalog','services')->middleware('permission:payments.view');
  Route::post('services',[CatalogController::class,'store'])->defaults('catalog','services')->middleware('permission:services.manage');
  Route::put('services/{id}',[CatalogController::class,'update'])->defaults('catalog','services')->whereNumber('id')->middleware('permission:services.manage');
  Route::delete('services/{id}',[CatalogController::class,'destroy'])->defaults('catalog','services')->whereNumber('id')->middleware('permission:services.manage');
  Route::get('guests',[GuestController::class,'index'])->middleware('permission:guests.view');Route::get('guests/{guest}',[GuestController::class,'show'])->middleware('permission:guests.view');Route::get('guests/{guest}/history',[GuestController::class,'history'])->middleware('permission:guests.view');
  Route::post('guests',[GuestController::class,'store'])->middleware('permission:guests.manage');Route::put('guests/{guest}',[GuestController::class,'update'])->middleware('permission:guests.manage');Route::delete('guests/{guest}',[GuestController::class,'destroy'])->middleware('permission:guests.manage');
  Route::get('calendar',[BookingController::class,'calendar'])->middleware('permission:rooms.view');
  Route::get('bookings',[BookingController::class,'index'])->middleware('permission:bookings.view');Route::get('bookings/{booking}',[BookingController::class,'show'])->middleware('permission:bookings.view');Route::post('bookings',[BookingController::class,'store'])->middleware('permission:bookings.create');Route::patch('bookings/{booking}/status',[BookingController::class,'status'])->middleware('permission:bookings.status');
  Route::post('bookings/{booking}/check-in',[StayController::class,'checkIn'])->middleware('permission:stays.manage');Route::post('bookings/{booking}/check-out',[StayController::class,'checkOut'])->middleware('permission:stays.manage');
  Route::get('bookings/{booking}/invoice',[FinanceController::class,'invoice'])->middleware('permission:bookings.view');Route::post('bookings/{booking}/payments',[FinanceController::class,'pay'])->middleware('permission:payments.create');Route::post('bookings/{booking}/services',[FinanceController::class,'charge'])->middleware('permission:payments.create');Route::post('bookings/{booking}/payments/{payment}/refund',[FinanceController::class,'refund'])->middleware('permission:payments.refund');
  Route::get('tasks',[TaskController::class,'index'])->middleware('permission:tasks.view');Route::get('tasks/{task}',[TaskController::class,'show'])->middleware('permission:tasks.view');Route::post('tasks',[TaskController::class,'store'])->middleware('permission:tasks.manage');Route::patch('tasks/{task}/assign',[TaskController::class,'assign'])->middleware('permission:tasks.manage');Route::patch('tasks/{task}/status',[TaskController::class,'status'])->middleware('permission:tasks.update');Route::get('assignees',[TaskController::class,'assignees'])->middleware('permission:tasks.manage');
  Route::get('reports',[ReportController::class,'index'])->middleware('permission:reports.view');Route::post('reports/export',[ReportController::class,'export'])->middleware('permission:reports.export');Route::get('reports/exports',[ReportController::class,'exports'])->middleware('permission:reports.export');Route::get('reports/exports/{export}/download',[ReportController::class,'download'])->middleware('permission:reports.export');
 });
});
