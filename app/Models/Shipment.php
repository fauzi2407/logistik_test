<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Shipment extends Model
{
    use HasFactory;

    protected $fillable = [
        'tracking_number',
        'delivery_order_id',
        'customer_id',
        'courier_id',
        'vehicle_id',
        'origin_hub_id',
        'destination_hub_id',
        'current_hub_id',
        'sender_name',
        'sender_phone',
        'sender_province',
        'sender_city',
        'sender_district',
        'sender_subdistrict',
        'sender_postal_code',
        'sender_address',
        'recipient_name',
        'recipient_phone',
        'recipient_province',
        'recipient_city',
        'recipient_district',
        'recipient_subdistrict',
        'recipient_postal_code',
        'recipient_address',
        'service_type',
        'is_bulky',
        'item_description',
        'qty_koli',
        'weight_kg',
        'dimensions',
        'length_cm',
        'width_cm',
        'height_cm',
        'volume_cbm',
        'volumetric_weight_kg',
        'declared_value',
        'negotiated_price',
        'extra_fee',
        'negotiation_notes',
        'shipping_fee',
        'insurance_fee',
        'total_amount',
        'payment_method',
        'payment_status',
        'status',
        'pod_receiver_name',
        'pod_receiver_relation',
        'pod_photo',
        'pod_signature',
        'pod_delivered_at',
        'pod_latitude',
        'pod_longitude',
        'pod_location_name',
        'pod_notes',
    ];

    protected function casts(): array
    {
        return [
            'is_bulky' => 'boolean',
            'pod_delivered_at' => 'datetime',
        ];
    }

    public function scopeBulky($query)
    {
        return $query->where('is_bulky', true);
    }

    public static function calculateBulkyMetrics(?float $lengthCm, ?float $widthCm, ?float $heightCm, int $qtyKoli = 1): array
    {
        $qty = max(1, $qtyKoli);
        $l = $lengthCm !== null && $lengthCm > 0 ? $lengthCm : null;
        $w = $widthCm !== null && $widthCm > 0 ? $widthCm : null;
        $h = $heightCm !== null && $heightCm > 0 ? $heightCm : null;

        if ($l && $w && $h) {
            $volumeCbm = round((($l * $w * $h) / 1000000) * $qty, 4);
            $volumetricWeightKg = round((($l * $w * $h) / 4000) * $qty, 2);
            $dimString = rtrim(rtrim(number_format($l, 2, '.', ''), '0'), '.')
                . ' x ' . rtrim(rtrim(number_format($w, 2, '.', ''), '0'), '.')
                . ' x ' . rtrim(rtrim(number_format($h, 2, '.', ''), '0'), '.')
                . ' cm';
            if ($qty > 1) {
                $dimString .= " ({$qty} Koli)";
            }

            return [
                'volume_cbm' => $volumeCbm,
                'volumetric_weight_kg' => $volumetricWeightKg,
                'dimensions' => $dimString,
            ];
        }

        return [
            'volume_cbm' => null,
            'volumetric_weight_kg' => null,
            'dimensions' => $qty > 1 ? "{$qty} Koli" : null,
        ];
    }

    public function deliveryOrder()
    {
        return $this->belongsTo(DeliveryOrder::class);
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function courier()
    {
        return $this->belongsTo(Courier::class);
    }

    public function vehicle()
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function originHub()
    {
        return $this->belongsTo(BranchHub::class, 'origin_hub_id');
    }

    public function destinationHub()
    {
        return $this->belongsTo(BranchHub::class, 'destination_hub_id');
    }

    public function currentHub()
    {
        return $this->belongsTo(BranchHub::class, 'current_hub_id');
    }

    public function trackingLogs()
    {
        return $this->hasMany(ShipmentTrackingLog::class)->orderBy('created_at', 'asc');
    }

    public function latestLog()
    {
        return $this->hasOne(ShipmentTrackingLog::class)->latestOfMany();
    }
}
