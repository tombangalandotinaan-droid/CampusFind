<?php
require_once 'config.php';
redirect(current_user() ? 'dashboard.php' : 'login.php');
