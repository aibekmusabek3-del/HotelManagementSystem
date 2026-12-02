<?php
return ['name'=>env('APP_NAME','Hotel Management System'),'env'=>env('APP_ENV','production'),'debug'=>(bool)env('APP_DEBUG',false),'url'=>env('APP_URL','http://localhost:8000'),'timezone'=>'Asia/Almaty','locale'=>'ru','fallback_locale'=>'en','faker_locale'=>'en_US','cipher'=>'AES-256-CBC','key'=>env('APP_KEY'),'maintenance'=>['driver'=>'file']];
