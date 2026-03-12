<?php
require_once __DIR__ . '/../includes/functions.php';

logoutUser();
header('Location: /Drinks_house/modules/login.php');
exit;
