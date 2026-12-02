<?php
require __DIR__.'/../backend/app/Services/ReportFile.php';
use App\Services\ReportFile;
$p=tempnam(sys_get_temp_dir(),'hotel-report-');
try{ReportFile::csv([['Показатель','Значение'],['guest','=1+1'],['room_revenue','18000.00']],$p);$csv=file_get_contents($p);if(!str_contains($csv,"'=1+1")||!str_contains($csv,'18000.00'))throw new RuntimeException('CSV check failed');echo "PASS: CSV export and formula escaping\n";}finally{unlink($p);}
