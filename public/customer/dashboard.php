<?php
require_once __DIR__ . '/../../config/auth.php';
savebitesRequireRole('customer');
header('Location: profile.php#overview');
exit;
