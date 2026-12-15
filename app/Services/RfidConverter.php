<?php

namespace App\Services;

use InvalidArgumentException;

class RfidConverter
{
    public const FORMAT_HIKPERSON = 'hikperson';
    public const FORMAT_READERA = 'readera';
    public const FORMAT_HIKVISION = 'hikvision';
    public const FORMAT_HEX = 'hex';

    /**
     * Daftar format input yang didukung oleh reader / input manual.
     *
     * @return array<string, string>
     */
    public static function formats(): array
    {
        return [
            self::FORMAT_HIKPERSON => 'Hik Person (10 Digit Decimal)',
            self::FORMAT_READERA => 'Reader A (Desimal Utuh) Sticker',
            self::FORMAT_HIKVISION => 'Hikvision LongRange 3D-5D (Wiegand 26-bit)',
            self::FORMAT_HEX => 'Hexadecimal DSS',
        ];
    }

    /**
     * Bersihkan input mentah dari reader (trim, hapus newline, uppercase).
     *
     * @param  string  $value
     * @return string
     */
    public static function normalizeRaw(string $value): string
    {
        return strtoupper(trim(preg_replace('/[\r\n]+/', '', $value)));
    }

    /**
     * Konversi nilai kartu dari format tertentu ke seluruh format output.
     *
     * @param  string  $inputValue
     * @param  string  $inputType
     * @return array<string, string|int>
     *
     * @throws \InvalidArgumentException
     */
    public static function convert(string $inputValue, string $inputType = self::FORMAT_HIKPERSON): array
    {
        $cleanValue = self::normalizeRaw($inputValue);

        if ($cleanValue === '') {
            throw new InvalidArgumentException('Nilai kartu tidak boleh kosong.');
        }

        // 1. Standarisasi semua input menjadi Decimal utuh (Reader A)
        if ($inputType === self::FORMAT_READERA) {
            if (! ctype_digit($cleanValue)) {
                throw new InvalidArgumentException('Format Reader A harus berupa angka desimal.');
            }
            $decValue = (int) $cleanValue;
        } elseif ($inputType === self::FORMAT_HIKVISION) {
            if (! ctype_digit($cleanValue) || strlen($cleanValue) > 8) {
                throw new InvalidArgumentException('Format Hikvision harus berupa angka maksimal 8 digit (3D-5D).');
            }
            $hikStr = str_pad($cleanValue, 8, '0', STR_PAD_LEFT);
            $fc = (int) substr($hikStr, 0, 3);
            $card = (int) substr($hikStr, 3, 5);
            $decValue = ($fc << 16) + $card;
        } elseif ($inputType === self::FORMAT_HEX) {
            if (! ctype_xdigit($cleanValue) || strlen($cleanValue) > 8) {
                throw new InvalidArgumentException('Format Hexadecimal DSS harus berupa karakter hex maksimal 8 digit.');
            }
            $decValue = (int) hexdec($cleanValue);
        } elseif ($inputType === self::FORMAT_HIKPERSON) {
            if (! ctype_digit($cleanValue) || strlen($cleanValue) > 10) {
                throw new InvalidArgumentException('Format Hik Person harus berupa angka desimal maksimal 10 digit.');
            }
            // Konversi Desimal 10 digit ke Hex, pastikan 8 karakter
            $hexInput = str_pad(base_convert($cleanValue, 10, 16), 8, '0', STR_PAD_LEFT);
            // Balikkan urutan byte (Little-Endian)
            $revHex = substr($hexInput, 6, 2)
                . substr($hexInput, 4, 2)
                . substr($hexInput, 2, 2)
                . substr($hexInput, 0, 2);
            $decValue = (int) hexdec($revHex);
        } else {
            throw new InvalidArgumentException("Format input tidak dikenal: {$inputType}");
        }

        // 2. Generate semua format output dari nilai Decimal (Reader A)
        $fcOut = $decValue >> 16;
        $cardOut = $decValue & 65535;

        $readerAOut = str_pad((string) $decValue, 8, '0', STR_PAD_LEFT);
        $hikvisionOut = sprintf('%03d%05d', $fcOut, $cardOut);
        $hexOut = strtoupper(str_pad(dechex($decValue), 8, '0', STR_PAD_LEFT));

        // Generate format Hik Person (Byte-Reversed, 10 digit decimal)
        $revHexOut = substr($hexOut, 6, 2)
            . substr($hexOut, 4, 2)
            . substr($hexOut, 2, 2)
            . substr($hexOut, 0, 2);
        $hikpersonOut = str_pad(base_convert($revHexOut, 16, 10), 10, '0', STR_PAD_LEFT);

        return [
            'readera' => $readerAOut,
            'hikvision' => $hikvisionOut,
            'hex' => $hexOut,
            'hikperson' => $hikpersonOut,
            'fc' => $fcOut,
            'card' => $cardOut,
        ];
    }

    /**
     * Konversi nilai kartu dari format input ke format standar penyimpanan database:
     * Hik Person (10 Digit Decimal).
     *
     * @param  string  $inputValue
     * @param  string  $inputType
     * @return string
     */
    public static function toHikPerson(string $inputValue, string $inputType = self::FORMAT_HIKPERSON): string
    {
        return (string) self::convert($inputValue, $inputType)['hikperson'];
    }
}
