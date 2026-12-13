<?php

namespace App\Enums;

enum Permission: string
{
    case ViewBatches = 'view_batches';
    case CreateBatch = 'create_batch';
    case UploadFile  = 'upload_file';
}