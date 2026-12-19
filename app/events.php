<?php

/*
 * events.php
 * Observer pattern: which listeners react to which event.
 * Listeners run in the order they are listed. To add a new reaction (e.g. send an email),
 * write a Listener class and add it here - no controller has to change.
 */

use App\Events\ItemDeleted;
use App\Events\ItemStatusChanged;
use App\Events\UserStatusChanged;
use App\Listeners\NotifyItemOwner;
use App\Listeners\NotifyMatchingOwners;
use App\Listeners\WriteAuditLog;

return [
    ItemStatusChanged::class => [
        NotifyItemOwner::class,       // "Your report was verified / rejected"
        NotifyMatchingOwners::class,  // "A possible match for your item was posted"
        WriteAuditLog::class,
    ],
    ItemDeleted::class => [
        NotifyItemOwner::class,       // "An admin removed your report"
        WriteAuditLog::class,
    ],
    UserStatusChanged::class => [
        WriteAuditLog::class,
    ],
];
