<?php
session_start();
session_unset();
session_destroy();

// go back two folders up: from Admin/Dashboard Admin/ → to votex_system/
header("Location: ../../index.php");
exit();
