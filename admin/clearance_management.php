<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

requireRole('admin');
define('CLEARANCE_MGMT_ROLE', 'admin');

$page_title = "Clearance Log & Monitoring";
include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/clearance_management_view.php';
include __DIR__ . '/../includes/footer.php';
