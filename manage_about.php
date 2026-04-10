<?php
session_start();
include 'config.php';

// Security Check
if (!isset($_SESSION['username']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: index.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'update_about_images') {
    if (!is_dir('uploads')) mkdir('uploads', 0777, true);

    // Upload Back Image (Forced to .jpg for consistent replacement)
    if (isset($_FILES['about_back']) && $_FILES['about_back']['error'] === UPLOAD_ERR_OK) {
        move_uploaded_file($_FILES['about_back']['tmp_name'], 'uploads/about_back.jpg');
    }

    // Upload Front Image (Forced to .jpg for consistent replacement)
    if (isset($_FILES['about_front']) && $_FILES['about_front']['error'] === UPLOAD_ERR_OK) {
        move_uploaded_file($_FILES['about_front']['tmp_name'], 'uploads/about_front.jpg');
    }

    header("Location: content.php?success=AboutUpdated#about");
    exit;
}
?>