<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class InvoiceItemType extends Model
{
    protected $fillable = [
        'firm_id',
        'code',
        'name',
        'default_hsn_sac',
        'default_unit',
        'status',
        'sort_order',
    ];

    public const DEFAULT_TYPES = [
        ['code' => 'plot_unit',   'name' => 'Plot / Unit',    'default_hsn_sac' => '9954',   'default_unit' => 'Sq.Ft', 'sort_order' => 1],
        ['code' => 'rent_month',  'name' => 'Rent / Lease',   'default_hsn_sac' => '997212', 'default_unit' => 'Month', 'sort_order' => 2],
        ['code' => 'labour_work', 'name' => 'Labour Work',    'default_hsn_sac' => '9954',   'default_unit' => 'Nos',   'sort_order' => 3],
        ['code' => 'material',    'name' => 'Material',       'default_hsn_sac' => '',       'default_unit' => 'Nos',   'sort_order' => 4],
        ['code' => 'service',     'name' => 'Service Charge', 'default_hsn_sac' => '9972',   'default_unit' => 'Nos',   'sort_order' => 5],
        ['code' => 'custom',      'name' => 'Custom Item',    'default_hsn_sac' => '',       'default_unit' => 'Nos',   'sort_order' => 6],
    ];

    public function firm()
    {
        return $this->belongsTo(Firm::class);
    }

    /**
     * Active item types visible to the given firm/admin context.
     */
    public static function availableFor(?int $firmId = null, bool $isFullAdmin = false): Collection
    {
        if (!Schema::hasTable('invoice_item_types')) {
            return collect(self::DEFAULT_TYPES)->map(fn($row) => new self($row));
        }

        $query = self::where('status', 'active')
            ->orderBy('sort_order')
            ->orderBy('name');

        if (!$isFullAdmin && $firmId) {
            $query->where(function ($q) use ($firmId) {
                $q->whereNull('firm_id')->orWhere('firm_id', $firmId);
            });
        }

        $types = $query->get();

        if ($types->isEmpty()) {
            return collect(self::DEFAULT_TYPES)->map(fn($row) => new self($row));
        }

        return $types;
    }

    /**
     * Generate a clean, unique code slug from a human name.
     */
    public static function generateUniqueCode(string $name, ?string $preferredCode = null): string
    {
        $base = Str::slug($preferredCode ?: $name, '_');
        if ($base === '') {
            $base = 'item_type';
        }
        $base = substr($base, 0, 50);

        $code = $base;
        $counter = 2;
        while (self::where('code', $code)->exists()) {
            $code = substr($base, 0, 45) . '_' . $counter;
            $counter++;
        }

        return $code;
    }
}
