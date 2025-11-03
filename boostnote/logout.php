<?php
session_start();
session_unset();  
session_destroy(); 

header("Location: boostnote.php");
exit();

?>
