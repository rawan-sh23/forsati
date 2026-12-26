<?php

declare(strict_types=1);

$query = http_build_query($_GET);
$target = 'php/users.php' . ($query !== '' ? '?' . $query : '');
header('Location: ' . $target, true, 307);
exit;
