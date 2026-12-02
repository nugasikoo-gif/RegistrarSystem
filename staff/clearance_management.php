<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

requireRole('staff');
define('CLEARANCE_MGMT_ROLE', 'staff');

$page_title = "Clearance Management";
include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/clearance_management_view.php';
include __DIR__ . '/../includes/footer.php';
