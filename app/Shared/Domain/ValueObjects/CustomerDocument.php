<?php

declare(strict_types=1);

namespace App\Shared\Domain\ValueObjects;

use InvalidArgumentException;

/**
 * Documento de identidad del comprador (catálogo 06 de SUNAT).
 *
 * «Sin documento» es el cliente varios de una boleta pequeña.
 */
final readonly class CustomerDocument
{
    public const string NONE = '-';

    public const string DNI = '1';

    public const string FOREIGN_ID = '4';

    public const string RUC = '6';

    public const string PASSPORT = '7';

    public const array LABELS = [
        self::NONE => 'Sin documento',
        self::DNI => 'DNI',
        self::FOREIGN_ID => 'Carné de extranjería',
        self::RUC => 'RUC',
        self::PASSPORT => 'Pasaporte',
    ];

    private function __construct(
        public string $type,
        public string $number,
    ) {}

    public static function none(): self
    {
        return new self(self::NONE, self::NONE);
    }

    /**
     * @throws InvalidArgumentException con un mensaje para el cajero si el número no es válido
     */
    public static function of(string $type, string $number): self
    {
        $number = strtoupper(trim($number));

        if ($type === self::NONE) {
            return self::none();
        }

        $valid = match ($type) {
            self::DNI => preg_match('/^\d{8}$/', $number) === 1,
            self::RUC => self::isValidRuc($number),
            self::FOREIGN_ID, self::PASSPORT => preg_match('/^[A-Z0-9]{4,12}$/', $number) === 1,
            default => throw new InvalidArgumentException('Tipo de documento no válido.'),
        };

        if (! $valid) {
            throw new InvalidArgumentException(match ($type) {
                self::DNI => 'El DNI debe tener 8 dígitos.',
                self::RUC => 'El RUC no es válido: revisa los 11 dígitos.',
                default => 'El número de documento no es válido.',
            });
        }

        return new self($type, $number);
    }

    public function isRuc(): bool
    {
        return $this->type === self::RUC;
    }

    public function isIdentified(): bool
    {
        return $this->type !== self::NONE;
    }

    /** RUC de 11 dígitos con prefijo de persona natural o jurídica y dígito verificador correcto. */
    public static function isValidRuc(string $ruc): bool
    {
        if (preg_match('/^(10|15|16|17|20)\d{9}$/', $ruc) !== 1) {
            return false;
        }

        $weights = [5, 4, 3, 2, 7, 6, 5, 4, 3, 2];
        $sum = 0;

        foreach ($weights as $i => $weight) {
            $sum += (int) $ruc[$i] * $weight;
        }

        $check = 11 - ($sum % 11);
        $check = match ($check) {
            10 => 0,
            11 => 1,
            default => $check,
        };

        return $check === (int) $ruc[10];
    }
}
