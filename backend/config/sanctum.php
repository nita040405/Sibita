<?php

$expirationMinutes = filter_var(
    env('SANCTUM_EXPIRATION', 120),
    FILTER_VALIDATE_INT,
    ['options' => ['min_range' => 1]],
);

return [
    // Personal access tokens expire after two hours by default.
    'expiration' => $expirationMinutes === false ? 120 : $expirationMinutes,
];
