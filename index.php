<?php
session_start();

if (isset($_SESSION['user_id'])) {
    header('Location: admin/index.php');
} else {
    header('Location: public/login.php');
}
exit();
