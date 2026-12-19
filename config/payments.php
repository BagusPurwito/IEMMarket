<?php

$reviewerIds = array_map(
    static fn (string $id): int => (int) trim($id),
    explode(',', (string) env('PAYMENT_REVIEWER_USER_IDS', '')),
);

return [
    'reviewer_user_ids' => array_values(array_filter(
        array_unique($reviewerIds),
        static fn (int $id): bool => $id > 0,
    )),
];
