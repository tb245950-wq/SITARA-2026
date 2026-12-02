<?php

use Illuminate\Http\Request;

$app = require __DIR__.'/smoke_bootstrap.php';
$app->handleRequest(Request::capture());
