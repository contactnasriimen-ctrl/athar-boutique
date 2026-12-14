<?php
require __DIR__ . '/../inc/admin.php';
$_SESSION = []; session_regenerate_id(true); session_destroy();
header('Location: login.php');
