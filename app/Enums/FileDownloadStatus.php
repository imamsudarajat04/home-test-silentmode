<?php

namespace App\Enums;

enum FileDownloadStatus
{
    case PENDING;
    case PROCESSING;
    case COMPLETED;
    case FAILED;
    case CANCELLED;
}
