<?php

if (! function_exists('rp')) {
    function rp(float|int|string|null $nominal, int $dec = 0): string
    {
        $val = (float) ($nominal ?? 0);
        $prefix = $val < 0 ? '-Rp ' : 'Rp ';
        return $prefix . number_format(abs($val), $dec, ',', '.');
    }
}

if (! function_exists('num')) {
    function num(float|int|string|null $val, int $dec = 0): string
    {
        return number_format((float) ($val ?? 0), $dec, ',', '.');
    }
}

if (! function_exists('valid_date')) {
    function valid_date(?string $input, ?string $fallback = null): string
    {
        $fallback ??= date('Y-m-d');
        if (! $input) {
            return $fallback;
        }
        $dt = \DateTime::createFromFormat('Y-m-d', trim($input));
        return ($dt && $dt->format('Y-m-d') === trim($input)) ? trim($input) : $fallback;
    }
}

if (! function_exists('valid_month')) {
    function valid_month(?string $input, ?string $fallback = null): string
    {
        $fallback ??= date('Y-m');
        if (! $input) {
            return $fallback;
        }
        $dt = \DateTime::createFromFormat('Y-m', trim($input));
        return ($dt && $dt->format('Y-m') === trim($input)) ? trim($input) : $fallback;
    }
}

if (! function_exists('tgl_id')) {
    function tgl_id(?string $date, string $format = 'd/m/Y'): string
    {
        if (! $date) {
            return '-';
        }
        $ts = strtotime($date);
        return $ts !== false ? date($format, $ts) : '-';
    }
}

if (! function_exists('bulan_id')) {
    function bulan_id(string $ym): string
    {
        $nama = [
            '01' => 'Januari', '02' => 'Februari', '03' => 'Maret', '04' => 'April',
            '05' => 'Mei', '06' => 'Juni', '07' => 'Juli', '08' => 'Agustus',
            '09' => 'September', '10' => 'Oktober', '11' => 'November', '12' => 'Desember',
        ];
        $parts = explode('-', $ym);
        if (count($parts) === 2 && isset($nama[$parts[1]])) {
            return $nama[$parts[1]] . ' ' . $parts[0];
        }
        return $ym;
    }
}

if (! function_exists('safe_excel_cell')) {
    /**
     * Prevent CSV/Excel formula injection (=, +, -, @, tab, CR)
     */
    function safe_excel_cell(?string $value): string
    {
        $str = (string) ($value ?? '');
        if ($str !== '' && preg_match('/^[=+\-@\t\r]/', $str)) {
            return "'" . $str;
        }
        return $str;
    }
}

if (! function_exists('prev_month_range')) {
    /**
     * Safe previous month range (avoids PHP strtotime('-1 month') overflow on 29th-31st)
     *
     * @return array{start: string, end: string}
     */
    function prev_month_range(): array
    {
        $firstOfThisMonth = new \DateTime('first day of this month');
        $firstOfPrev      = (clone $firstOfThisMonth)->modify('-1 month');
        $lastOfPrev       = (clone $firstOfThisMonth)->modify('-1 day');
        return [
            'start' => $firstOfPrev->format('Y-m-d'),
            'end'   => $lastOfPrev->format('Y-m-d'),
        ];
    }
}
