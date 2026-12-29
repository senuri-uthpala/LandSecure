<?php
require 'includes/bootstrap.php';
unset($_SESSION['public_id'], $_SESSION['ds_id'], $_SESSION['excel_preview']);
redirect('index.php');
