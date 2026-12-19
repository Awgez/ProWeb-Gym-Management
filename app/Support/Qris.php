<?php

namespace App\Support;

/**
 * Pembuat payload QRIS (standar EMVCo).
 *
 * - staticPayload(): payload QRIS statis (tanpa nominal). Dipakai kalau kamu belum punya
 *   QRIS merchant asli (mode demo). Isi GYM_QRIS_PAYLOAD di .env dengan teks QRIS asli
 *   merchant (hasil decode QR dari PJSP / bank) untuk pembayaran sungguhan.
 * - dynamic(): ubah QRIS statis jadi dinamis, menyisipkan nominal transaksi (tag 54)
 *   dan menghitung ulang CRC16.
 */
class Qris
{
    /** Hitung CRC16-CCITT (poly 0x1021, init 0xFFFF) dalam 4 digit hex kapital. */
    public static function crc16(string $data): string
    {
        $crc = 0xFFFF;
        foreach (str_split($data) as $char) {
            $crc ^= ord($char) << 8;
            for ($i = 0; $i < 8; $i++) {
                $crc = ($crc & 0x8000) ? (($crc << 1) ^ 0x1021) : ($crc << 1);
                $crc &= 0xFFFF;
            }
        }

        return strtoupper(str_pad(dechex($crc), 4, '0', STR_PAD_LEFT));
    }

    /** Pecah string TLV tingkat atas menjadi [tag => value]. */
    public static function parse(string $payload): array
    {
        $out = [];
        $i = 0;
        $len = strlen($payload);
        while ($i + 4 <= $len) {
            $tag = substr($payload, $i, 2);
            $size = (int) substr($payload, $i + 2, 2);
            $out[$tag] = substr($payload, $i + 4, $size);
            $i += 4 + $size;
        }

        return $out;
    }

    private static function tlv(string $tag, string $value): string
    {
        return $tag . str_pad((string) strlen($value), 2, '0', STR_PAD_LEFT) . $value;
    }

    /** Susun TLV (diurutkan menurut tag) lalu tambahkan CRC. */
    private static function build(array $fields): string
    {
        unset($fields['63']);
        ksort($fields, SORT_STRING);

        $body = '';
        foreach ($fields as $tag => $value) {
            $body .= self::tlv((string) $tag, $value);
        }
        $body .= '6304';

        return $body . self::crc16($body);
    }

    /** QRIS statis versi demo, dibuat dari data merchant di config/gym.php. */
    public static function staticPayload(): string
    {
        $cfg = config('gym.qris');
        if (!empty($cfg['payload'])) {
            return trim($cfg['payload']);
        }

        $nmid = $cfg['nmid'];

        return self::build([
            '00' => '01',
            '01' => '11',
            '26' => self::tlv('00', 'ID.CO.QRIS.WWW') . self::tlv('01', 'ID' . $nmid) . self::tlv('02', $nmid) . self::tlv('03', 'UME'),
            '51' => self::tlv('00', 'ID.CO.QRIS.WWW') . self::tlv('02', $nmid) . self::tlv('03', 'UME'),
            '52' => '7997',
            '53' => '360',
            '58' => 'ID',
            '59' => mb_substr(strtoupper($cfg['merchant']), 0, 25),
            '60' => mb_substr(strtoupper($cfg['city']), 0, 15),
            '61' => $cfg['postal_code'],
        ]);
    }

    /** QRIS dinamis: statis + nominal transaksi. */
    public static function dynamic(int $amount, ?string $static = null): string
    {
        $fields = self::parse($static ?? self::staticPayload());
        $fields['01'] = '12';                    // 11 = statis, 12 = dinamis
        $fields['54'] = (string) $amount;        // nominal tanpa desimal

        return self::build($fields);
    }

    /** Payload dianggap QRIS asli (bukan demo) bila diisi lewat .env. */
    public static function isDemo(): bool
    {
        return empty(config('gym.qris.payload'));
    }
}
