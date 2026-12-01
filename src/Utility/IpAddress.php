<?php
/**
 * NataPHP Framework
 *
 * Copyright (c) Sérgio Dinis Lopes. (http://nataphp.com)
 *
 * Licensed under The MIT License
 * For full copyright and license information, please see the LICENSE.txt
 * Redistributions of files must retain the above copyright notice.
 *
 * @copyright     Copyright (c) Sérgio Dinis Lopes. (http://nataphp.com)
 * @link          http://nataphp.com NataPHP Project
 * @since         NataPHP 1.1.10
 * @license       http://www.opensource.org/licenses/mit-license.php MIT License
 */

namespace Nata\Utility;

/**
 * IP address helpers (IPv4 and IPv6).
 */
class IpAddress {

/**
 * Whether a string is a valid IPv4 or IPv6 address.
 *
 * @param string $address Address
 * @return bool
 */
    public static function isValid(string $address): bool {
        return filter_var($address, FILTER_VALIDATE_IP) !== false;
    }

/**
 * Whether an address is inside a CIDR range ("173.245.48.0/20",
 * "2400:cb00::/32") or equal to a single address ("10.0.0.1").
 *
 * @param string $address Address
 * @param string $range CIDR range or single address
 * @return bool False for an invalid address or range, or a different family
 */
    public static function inRange(string $address, string $range): bool {
        $parts = explode('/', trim($range), 2);
        $addressBytes = @inet_pton(trim($address));
        $networkBytes = @inet_pton($parts[0]);
        if ($addressBytes === false || $networkBytes === false || strlen($addressBytes) !== strlen($networkBytes)) {
            return false;
        }
        $totalBits = strlen($addressBytes) * 8;
        if (isset($parts[1])) {
            if (!ctype_digit($parts[1]) || (int)$parts[1] > $totalBits) {
                return false;
            }
            $prefixLength = (int)$parts[1];
        } else {
            $prefixLength = $totalBits;
        }

        $fullBytes = intdiv($prefixLength, 8);
        if (substr($addressBytes, 0, $fullBytes) !== substr($networkBytes, 0, $fullBytes)) {
            return false;
        }
        $remainingBits = $prefixLength % 8;
        if ($remainingBits === 0) {
            return true;
        }
        $mask = (0xFF << (8 - $remainingBits)) & 0xFF;

        return (ord($addressBytes[$fullBytes]) & $mask) === (ord($networkBytes[$fullBytes]) & $mask);
    }

/**
 * Whether an address is inside any of the ranges.
 *
 * @param string $address Address
 * @param array<int, string> $ranges CIDR ranges or single addresses
 * @return bool
 */
    public static function inAnyRange(string $address, array $ranges): bool {
        foreach ($ranges as $range) {
            if (static::inRange($address, (string)$range)) {
                return true;
            }
        }

        return false;
    }

}
