<?php
it('returns a successful health response', function () {
    $this->getJson('/api/v1/health')->assertOk()->assertJson(['success'=>true,'application'=>'Hotel Management System']);
});
