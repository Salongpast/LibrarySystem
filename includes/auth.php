<?php

session_start();

function requireLogin() {

    if (!isset($_SESSION['user_id'])) {
        header('Location: /library/login.php');
        exit;
    }
}

function requireAdmin() {

    requireLogin();

    if ($_SESSION['role'] !== 'admin') {
        http_response_code(403);
        exit('Access denied.');
    }
}

function requireStudent() {

    requireLogin();

    if ($_SESSION['role'] !== 'student') {
        http_response_code(403);
        exit('Access denied.');
    }
}

function requireLibrarian() {

    requireLogin();

    if ($_SESSION['role'] !== 'librarian') {
        http_response_code(403);
        exit('Access denied.');
    }
}