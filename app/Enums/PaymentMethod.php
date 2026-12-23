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
    case CimbVa = 'cimbva';
    case DanamonVa = 'danamonva';
    case Gopay = 'gopay';
    case Shopeepay = 'shopeepay';
    case Ovo = 'ovo';
    case Dana = 'dana';
    case Indomaret = 'indomaret';
    case Alfamart = 'alfamart';
    case Akulaku = 'akulaku';
    case Kredivo = 'kredivo';
    case BcaKlikpay = 'bca_klikpay';
    case CreditCard = 'credit_card';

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
            'va_cimb', 'cimb_va', 'cimb' => self::CimbVa->value,
            'va_danamon', 'danamon_va', 'danamon' => self::DanamonVa->value,
            'cstore_indomaret' => self::Indomaret->value,
            'cstore_alfamart' => self::Alfamart->value,
            'klikpay' => self::BcaKlikpay->value,
            'cc', 'card' => self::CreditCard->value,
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
            self::CimbVa,
            self::DanamonVa,
        ], true);
    }

    public static function midtransEnabledValues(): array
    {
        $configured = config('services.midtrans.enabled_methods', self::values());
        $configured = is_array($configured) ? $configured : [];

        return array_values(array_filter(
            self::values(),
            static fn (string $method): bool => in_array($method, $configured, true)
                && self::tryFrom($method)?->midtransPaymentType() !== null
        ));
    }

    public function isSupportedByMidtransCore(): bool
    {
        return $this->midtransPaymentType() !== null
            && in_array($this->value, self::midtransEnabledValues(), true);
    }

    public function midtransPaymentType(): ?string
    {
        return match ($this) {
            self::Qris => 'qris',
            self::BriVa,
            self::BcaVa,
            self::BniVa,
            self::PermataVa,
            self::CimbVa,
            self::DanamonVa => 'bank_transfer',
            self::MandiriVa => 'echannel',
            self::Gopay => 'gopay',
            self::Shopeepay => 'shopeepay',
            self::Ovo => 'ovo',
            self::Dana => 'dana',
            self::Indomaret, self::Alfamart => 'cstore',
            self::Akulaku => 'akulaku',
            self::Kredivo => 'kredivo',
            self::BcaKlikpay => 'bca_klikpay',
            self::CreditCard => 'credit_card',
        };
    }

    public function midtransBankCode(): ?string
    {
        return match ($this) {
            self::BriVa => 'bri',
            self::BcaVa => 'bca',
            self::BniVa => 'bni',
            self::PermataVa => 'permata',
            self::CimbVa => 'cimb',
            self::DanamonVa => 'danamon',
            default => null,
        };
    }

    public function minAmount(): int
    {
        return match ($this) {
            self::BcaVa,
            self::CreditCard,
            self::Indomaret,
            self::BcaKlikpay => 10000,
            self::Akulaku => 5000,
            default => 1000,
        };
    }

    public function midtransCstoreName(): ?string
    {
        return match ($this) {
            self::Indomaret => 'indomaret',
            self::Alfamart => 'alfamart',
            default => null,
        };
    }
}
