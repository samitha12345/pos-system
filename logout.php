<?php
require 'includes/bootstrap.php';
if (user()) audit('logout', user()['username']);
$_SESSION = []; session_destroy();
redirect('index.php');
