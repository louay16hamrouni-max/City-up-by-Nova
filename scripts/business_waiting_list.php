<?php
if(PHP_SAPI!=='cli'){http_response_code(403);exit;}
$root=dirname(__DIR__);
require $root.'/app/helpers.php';require $root.'/config/database.php';
require $root.'/app/Models/BusinessAdvanced.php';
(new BusinessAdvanced())->refresh();
echo "Business waiting list refreshed.\n";
