<?php
require __DIR__ . '/_bootstrap.php';

$userId = require_user();
json_out(build_state($userId));
