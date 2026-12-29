<?php

declare(strict_types=1);

namespace App\Enums;

/** Status Percakapan. */
enum ConversationStatus: string
{
    case Active = 'active';
    case Archived = 'archived';
}
