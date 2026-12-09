<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * One uploaded CSV: preview -> queued -> completed (or failed).
 * Nothing is mass assignable.
 */
class LeadImport extends Model
{
    public const PREVIEW = 'preview';

    public const QUEUED = 'queued';

    public const COMPLETED = 'completed';

    public const FAILED = 'failed';

    protected $attributes = ['status' => self::PREVIEW, 'imported_count' => 0, 'skipped_count' => 0];
}
