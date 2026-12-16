<?php
require_once 'config.php';
if (current_user()) log_activity((int)current_user()['user_id'], 'Signed out');
$_SESSION = [];
session_destroy();
redirect('login.php');
