<?php
namespace Tests;
abstract class TestCase extends \Illuminate\Foundation\Testing\TestCase {
 public function createApplication(){ $app=parent::createApplication(); if(config('database.default')!=='mysql'||config('database.connections.mysql.database')!=='hotel_management_test')throw new \RuntimeException('Tests require the isolated MySQL hotel_management_test database'); return $app; }
}
