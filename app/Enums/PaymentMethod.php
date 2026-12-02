<?php

namespace App\Enums;

enum PaymentMethod: string
{
    case Qris = 'qris';
    case BriVa = 'briva';
    case BcaVa = 'bcava';
    case BniVa = 'bniva';
    case MandiriVa = 'mandiriva';
    case PermataVa = 'permatava';
    case Gopay = 'gopay';
    case Ovo = 'ovo';
    case Dana = 'dana';
    case CreditCard = 'credit_card';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(
            static fn (self $case): string => $case->value,
            self::cases()
        );
    }

    public static function normalize(string $method): string
    {
        $normalized = mb_strtolower(trim($method));

        return match ($normalized) {
            'va_bri', 'bri_va' => self::BriVa->value,
            'va_bca', 'bca_va' => self::BcaVa->value,
            'va_bni', 'bni_va' => self::BniVa->value,
            'va_mandiri', 'mandiri_va' => self::MandiriVa->value,
            'va_permata', 'permata_va' => self::PermataVa->value,
            default => $normalized,
        };
    }

    public function isVirtualAccount(): bool
    {
        return in_array($this, [
            self::BriVa,
            self::BcaVa,
            self::BniVa,
            self::MandiriVa,
            self::PermataVa,
        ], true);
    }

    public function isSupportedByMidtransCore(): bool
    {
        return $this->midtransPaymentType() !== null;
    }

    public function midtransPaymentType(): ?string
    {
        return match ($this) {
            self::Qris => 'qris',
            self::BriVa, self::BcaVa, self::BniVa, self::PermataVa => 'bank_transfer',
            self::MandiriVa => 'echannel',
            self::Gopay => 'gopay',
            default => null,
        };
    }

    public function midtransBankCode(): ?string
    {
        return match ($this) {
            self::BriVa => 'bri',
            self::BcaVa => 'bca',
            self::BniVa => 'bni',
            self::PermataVa => 'permata',
            default => null,
        };
    }
}
