<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

requireRole('admin');
define('RELEASED_DOCS_ACCESS', true);

$page_title = "Released Documents Log";
include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/released_documents_view.php';
include __DIR__ . '/../includes/footer.php';
