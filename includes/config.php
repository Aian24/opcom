<?php
declare(strict_types=1);

// Application & Database Configuration
define('APP_NAME', 'OPCOM');
define('APP_FULL_TITLE', 'OPCOM | Meeting Productivity Tracker');
define('BASE_URL', '/OPCOM');

define('DB_HOST', '127.0.0.1');
define('DB_PORT', '3306');
define('DB_NAME', 'opcom_tracker');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

// Exact Excel Data Validation Lists (Action Tracker Sheet)
define('PRIORITY_OPTIONS', ['Critical', 'High', 'Medium', 'Low']);
define('STATUS_OPTIONS', ['Started', 'In Progress', 'For Follow-up', 'Completed', 'Delayed']);
define('DEADLINE_FLAG_OPTIONS', ['Overdue', 'Due Soon', 'On Track']);

// Default timezone aligned with local meeting schedule
date_default_timezone_set('Asia/Manila');

