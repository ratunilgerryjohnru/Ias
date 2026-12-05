<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;

class AuditLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id', 'action', 'subject', 'details', 'ip_address',
    ];

    public function setIpAddressAttribute(?string $ipAddress): void
    {
        if ($ipAddress === null) {
            $this->attributes['ip_address'] = null;

            return;
        }

        $packedAddress = inet_pton($ipAddress);
        if ($packedAddress === false) {
            throw new InvalidArgumentException('Audit log IP address must be a valid IPv4 or IPv6 address.');
        }

        $prefixLength = strlen($packedAddress) === 4 ? 3 : 8;
        $maskedAddress = inet_ntop(
            substr($packedAddress, 0, $prefixLength)
            .str_repeat("\0", strlen($packedAddress) - $prefixLength)
        );

        if ($maskedAddress === false) {
            throw new InvalidArgumentException('Audit log IP address could not be masked.');
        }

        $this->attributes['ip_address'] = $maskedAddress;
    }
}
