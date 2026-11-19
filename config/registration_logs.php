<?php

return [
    'default_per_page' => (int) env('REGISTRATION_LOGS_PER_PAGE', 10),
    'max_per_page' => (int) env('REGISTRATION_LOGS_MAX_PER_PAGE', 50),
];
