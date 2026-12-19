<?php
function staffUserIds(): array {
    $configured = getenv('STAFF_USER_IDS') ?: '9,10';
    $ids = array_filter(array_map('intval', explode(',', $configured)), static fn(int $id): bool => $id > 0);
    return array_values(array_unique($ids));
}

function isStaffUserId(int $id): bool {
    return in_array($id, staffUserIds(), true);
}
