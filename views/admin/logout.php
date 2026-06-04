<?php
// Admin logout handler

if (!defined("BASE_PATH")) {
    define("BASE_PATH", dirname(dirname(dirname(__DIR__))));
}
require_once BASE_PATH . "/common/bootstrap.php";
require_once BASE_PATH . "/admin/auth.php";

admin_logout();
