<?php

namespace App\Enums;

enum Permission: string
{
    case ViewBatches   = 'view_batches';
    case UploadFile    = 'upload_file';
    case ReviewBatches = 'review_batches';
    case IngestBatches = 'ingest_batches'; // the settlement engine sends batches
}