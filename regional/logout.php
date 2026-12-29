<?php
require 'common.php';
check_csrf();
unset($_SESSION['officer_id'], $_SESSION['import']);
redirect('login.php');
