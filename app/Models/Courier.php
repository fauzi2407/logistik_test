<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Courier extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'branch_hub_id',
        'vehicle_id',
        'courier_code',
        'name',
        'phone',
        'address',
        'province',
        'city',
        'district',
        'subdistrict',
        'postal_code',
        'emergency_phone',
        'birth_date',
        'ktp_number',
        'ktp_photo',
        'ijazah_photo',
        'latest_photo',
        'vehicle_photo',
        'stnk_photo',
        'sim_photo',
        'basic_salary',
        'commission_per_delivery',
        'license_number',
        'status',
    ];

    public function getAgeAttribute()
    {
        return $this->birth_date ? \Carbon\Carbon::parse($this->birth_date)->age : null;
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function branchHub()
    {
        return $this->belongsTo(BranchHub::class);
    }

    public function vehicle()
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function shipments()
    {
        return $this->hasMany(Shipment::class);
    }

    public function assignments()
    {
        return $this->hasMany(CourierAssignment::class);
    }

    public function cashAdvances()
    {
        return $this->hasMany(CourierCashAdvance::class);
    }

    public function activeCashAdvances()
    {
        return $this->hasMany(CourierCashAdvance::class)->where('status', 'approved');
    }

    public static function normalizePhone(?string $phone): string
    {
        $digits = preg_replace('/[^0-9]/', '', (string) $phone);
        if ($digits === '') {
            return '';
        }
        if (str_starts_with($digits, '62')) {
            return '0' . substr($digits, 2);
        }
        return $digits;
    }

    /**
     * Resolve Courier profile for a logged-in courier User.
     * Automatically links an unlinked Courier matching phone or name.
     */
    public static function resolveForUser(?User $user): ?self
    {
        if (!$user) {
            return null;
        }

        $courier = self::where('user_id', $user->id)->first();
        if ($courier) {
            return $courier;
        }

        $unlinkedCouriers = self::whereNull('user_id')->get();
        $userPhone = self::normalizePhone($user->phone);
        $userName = mb_strtolower(trim((string) $user->name));

        $matched = null;

        if ($userPhone !== '') {
            $matched = $unlinkedCouriers->first(function (self $c) use ($userPhone) {
                return self::normalizePhone($c->phone) === $userPhone;
            });
        }

        if (!$matched && $userName !== '') {
            $matched = $unlinkedCouriers->first(function (self $c) use ($userName) {
                return mb_strtolower(trim((string) $c->name)) === $userName;
            });
        }

        if ($matched) {
            $matched->update(['user_id' => $user->id]);
            return $matched;
        }

        return null;
    }

    /**
     * Resolve and auto-link a courier User account for a Courier profile.
     */
    public static function resolveUserForCourier(self $courier): ?User
    {
        if ($courier->user_id) {
            return $courier->user;
        }

        $linkedUserIds = self::whereNotNull('user_id')->pluck('user_id')->all();
        $candidateUsers = User::where('role', 'courier')
            ->when(!empty($linkedUserIds), fn($q) => $q->whereNotIn('id', $linkedUserIds))
            ->get();

        $courierPhone = self::normalizePhone($courier->phone);
        $courierName = mb_strtolower(trim((string) $courier->name));

        $matchedUser = null;

        if ($courierPhone !== '') {
            $matchedUser = $candidateUsers->first(function (User $u) use ($courierPhone) {
                return self::normalizePhone($u->phone) === $courierPhone;
            });
        }

        if (!$matchedUser && $courierName !== '') {
            $matchedUser = $candidateUsers->first(function (User $u) use ($courierName) {
                return mb_strtolower(trim((string) $u->name)) === $courierName;
            });
        }

        if ($matchedUser) {
            $courier->update(['user_id' => $matchedUser->id]);
            if (!empty($courier->phone) && self::normalizePhone($matchedUser->phone) !== self::normalizePhone($courier->phone)) {
                $matchedUser->update(['phone' => $courier->phone]);
            }
            return $matchedUser;
        }

        return null;
    }
}
