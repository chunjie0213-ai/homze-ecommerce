<?php
require '../base.php';

logout_user();

redirect('http://localhost:8000/admin/login.php?secret=123456');
?>