<?php require_once 'config/config.php';
unset($_SESSION['user_id'], $_SESSION['user_name']); session_regenerate_id(true);
flash('success', 'You have been logged out.'); redirect(url());
