<?php
define('IS_API', true);
require __DIR__ . '/../includes/init.php';

json_error(404, 'NOT_FOUND', 'The requested endpoint does not exist.');
