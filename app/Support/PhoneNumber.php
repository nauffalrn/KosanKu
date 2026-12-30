<?php

namespace App\Support;

/**
 * Nomor HP Indonesia bisa ditulis 0812..., +62812..., atau 62812... Semuanya nomor yang sama.
 */
final class PhoneNumber
{
    /** Aturan nomor yang disimpan: diawali 08 atau +628, total 10-15 digit. */
    public const REGEX = '/^(\+62|0)8\d{8,12}$/';

    /** Tautan chat WhatsApp dengan pesan yang sudah terisi. */
    public static function whatsAppUrl(string $phone, string $message): string
    {
        return 'https://wa.me/'.self::international($phone).'?text='.rawurlencode($message);
    }

    /** Kode negara tanpa "+", contoh 0812... menjadi 62812... Spasi dan tanda hubung dibuang. */
    public static function international(string $phone): string
    {
        return preg_replace(['/\D/', '/^0/'], ['', '62'], $phone);
    }

    /** Bentuk yang disimpan untuk penyewa: 0812..., apa pun cara menulisnya. */
    public static function local(string $phone): string
    {
        return preg_replace('/^62/', '0', self::international($phone));
    }

    /** Untuk dibaca manusia, contoh +6281234567890 menjadi 0812-3456-7890. */
    public static function readable(string $phone): string
    {
        return implode('-', str_split(self::local($phone), 4));
    }
}
