<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ProductImport extends Model
{
    use HasFactory;

    public const STATUS_PENDING = 'pending';
    public const STATUS_RUNNING = 'running';
    public const STATUS_COMPLETED = 'completed';
    public const STATUS_FAILED = 'failed';

    public const MODE_STANDARD = 'standard';
    public const MODE_EXTERNAL = 'external';

    public const ROLLBACK_NONE = 'none';
    public const ROLLBACK_ROLLED_BACK = 'rolled_back';

    protected $table = 'product_imports';

    public $guarded = [];

    protected $casts = [
        'can_update'     => 'boolean',
        'total_rows'     => 'integer',
        'processed_rows' => 'integer',
        'created_count'  => 'integer',
        'updated_count'  => 'integer',
        'failed_count'   => 'integer',
        'warning_count'  => 'integer',
        'started_at'     => 'datetime',
        'finished_at'    => 'datetime',
        'rolled_back_at' => 'datetime',
        'rollback_report' => 'array',
    ];

    //relations
    public function vendor()
    {
        return $this->belongsTo(Vendor::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function items()
    {
        return $this->hasMany(ProductImportItem::class)->orderBy('row_number');
    }

    public function changes()
    {
        return $this->hasMany(ProductImportChange::class)->orderBy('row_number');
    }

    public function rolledBackBy()
    {
        return $this->belongsTo(User::class, 'rolled_back_by');
    }

    //helpers
    public function isFinished()
    {
        return in_array($this->status, [self::STATUS_COMPLETED, self::STATUS_FAILED], true);
    }

    public function isRolledBack()
    {
        return $this->rollback_status === self::ROLLBACK_ROLLED_BACK;
    }

    public function canBeRolledBack()
    {
        return $this->status === self::STATUS_COMPLETED && !$this->isRolledBack();
    }

    public function progressPercent()
    {
        $total = (int) $this->total_rows;

        if ($total <= 0) {
            return $this->isFinished() ? 100 : 0;
        }

        return (int) min(100, floor(((int) $this->processed_rows / $total) * 100));
    }

    public function summary()
    {
        return [
            'total'    => (int) $this->total_rows,
            'created'  => (int) $this->created_count,
            'updated'  => (int) $this->updated_count,
            'failed'   => (int) $this->failed_count,
            'warnings' => (int) $this->warning_count,
        ];
    }
}
