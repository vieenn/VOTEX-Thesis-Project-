<?php
session_start();
session_unset();
session_destroy();

// Go up 2 levels from "Dashboard Student" to "votex_system"
header("Location: ../../index.php");
exit();
?>
