<?php

namespace App\Support;

use Illuminate\Support\HtmlString;

/** Tiny server-side SVG charts (no JavaScript, no external libraries, work offline and in print/PDF). */
class Charts
{
    public const COLORS = ['#4f46e5', '#10b981', '#f59e0b', '#a855f7', '#94a3b8', '#ef4444', '#0ea5e9'];

    private static int $seq = 0;

    private static function uid(): string
    {
        return 'c'.(++self::$seq).substr(md5((string) microtime(true)), 0, 4);
    }

    private static function nice(float $max): float
    {
        if ($max <= 0) {
            return 1;
        }
        $pow = 10 ** floor(log10($max));
        foreach ([1, 2, 2.5, 5, 10] as $m) {
            if ($m * $pow >= $max) {
                return $m * $pow;
            }
        }

        return 10 * $pow;
    }

    public static function compact(float $v): string
    {
        if ($v >= 1_000_000) {
            return rtrim(rtrim(number_format($v / 1_000_000, 1), '0'), '.').'M';
        }
        if ($v >= 1000) {
            return rtrim(rtrim(number_format($v / 1000, 1), '0'), '.').'K';
        }

        return (string) round($v);
    }

    /** Smooth path through points (monotone-ish cubic). */
    private static function smooth(array $pts): string
    {
        if (count($pts) < 2) {
            return '';
        }
        $d = sprintf('M%.1f,%.1f', $pts[0][0], $pts[0][1]);
        for ($i = 0; $i < count($pts) - 1; $i++) {
            $p0 = $pts[max(0, $i - 1)];
            $p1 = $pts[$i];
            $p2 = $pts[$i + 1];
            $p3 = $pts[min(count($pts) - 1, $i + 2)];
            $c1x = $p1[0] + ($p2[0] - $p0[0]) / 6;
            $c1y = $p1[1] + ($p2[1] - $p0[1]) / 6;
            $c2x = $p2[0] - ($p3[0] - $p1[0]) / 6;
            $c2y = $p2[1] - ($p3[1] - $p1[1]) / 6;
            $d .= sprintf(' C%.1f,%.1f %.1f,%.1f %.1f,%.1f', $c1x, $c1y, $c2x, $c2y, $p2[0], $p2[1]);
        }

        return $d;
    }

    /**
     * Line / area chart.
     *
     * @param array<int, string> $labels
     * @param array<int, array{name?: string, color?: string, data: array<int, float|int>}> $series
     */
    public static function line(array $labels, array $series, int $w = 640, int $h = 260, bool $area = true, bool $dots = true, bool $valueLabels = false): HtmlString
    {
        $padL = 46;
        $padR = 16;
        $padT = 16;
        $padB = 30;
        $max = self::nice((float) max(1, ...array_map(fn ($s) => max($s['data'] ?: [0]), $series)));
        $n = max(2, count($labels));
        $x = fn ($i) => $padL + ($w - $padL - $padR) * ($i / ($n - 1));
        $y = fn ($v) => $padT + ($h - $padT - $padB) * (1 - $v / $max);
        $uid = self::uid();
        $o = '<svg class="chart-svg w-full h-auto" viewBox="0 0 '.$w.' '.$h.'" xmlns="http://www.w3.org/2000/svg" role="img">';
        $o .= '<defs>';
        foreach ($series as $k => $s) {
            $c = $s['color'] ?? self::COLORS[$k % 7];
            $o .= '<linearGradient id="'.$uid.$k.'" x1="0" x2="0" y1="0" y2="1"><stop offset="0" stop-color="'.$c.'" stop-opacity="0.22"/><stop offset="1" stop-color="'.$c.'" stop-opacity="0"/></linearGradient>';
        }
        $o .= '</defs>';
        for ($g = 0; $g <= 5; $g++) {
            $v = $max * $g / 5;
            $yy = $y($v);
            $o .= '<line x1="'.$padL.'" x2="'.($w - $padR).'" y1="'.round($yy, 1).'" y2="'.round($yy, 1).'" stroke="#e2e8f0" stroke-dasharray="3 4"/>';
            $o .= '<text x="'.($padL - 8).'" y="'.round($yy + 4, 1).'" text-anchor="end" font-size="11" fill="#94a3b8">'.self::compact($v).'</text>';
        }
        foreach ($labels as $i => $label) {
            $o .= '<text x="'.round($x($i), 1).'" y="'.($h - 8).'" text-anchor="middle" font-size="11" fill="#64748b">'.e($label).'</text>';
        }
        foreach ($series as $k => $s) {
            $c = $s['color'] ?? self::COLORS[$k % 7];
            $pts = [];
            foreach (array_values($s['data']) as $i => $v) {
                $pts[] = [$x($i), $y($v)];
            }
            $path = self::smooth($pts);
            if ($area && $path) {
                $o .= '<path d="'.$path.' L'.round($pts[count($pts) - 1][0], 1).','.($h - $padB).' L'.round($pts[0][0], 1).','.($h - $padB).' Z" fill="url(#'.$uid.$k.')"/>';
            }
            $o .= '<path d="'.$path.'" fill="none" stroke="'.$c.'" stroke-width="2.4" stroke-linecap="round"/>';
            if ($dots) {
                foreach ($pts as $i => $p) {
                    $o .= '<circle cx="'.round($p[0], 1).'" cy="'.round($p[1], 1).'" r="3.6" fill="#fff" stroke="'.$c.'" stroke-width="2"/>';
                    if ($valueLabels) {
                        $o .= '<text x="'.round($p[0], 1).'" y="'.round($p[1] - 10, 1).'" text-anchor="middle" font-size="11" font-weight="600" fill="#334155">'.number_format($s['data'][$i]).'</text>';
                    }
                }
            }
        }
        $o .= '</svg>';

        return new HtmlString($o);
    }

    /** @param array<int, string> $labels @param array<int, float|int> $values */
    public static function bars(array $labels, array $values, int $w = 640, int $h = 260, string $color = '#c7d2fe', string $highlight = '#7c5cf0'): HtmlString
    {
        $padL = 46;
        $padR = 12;
        $padT = 24;
        $padB = 30;
        $max = self::nice((float) max(1, ...($values ?: [0])));
        $n = max(1, count($values));
        $slot = ($w - $padL - $padR) / $n;
        $bw = min(46, $slot * 0.6);
        $y = fn ($v) => $padT + ($h - $padT - $padB) * (1 - $v / $max);
        $o = '<svg class="chart-svg w-full h-auto" viewBox="0 0 '.$w.' '.$h.'" xmlns="http://www.w3.org/2000/svg" role="img">';
        for ($g = 0; $g <= 5; $g++) {
            $v = $max * $g / 5;
            $yy = round($y($v), 1);
            $o .= '<line x1="'.$padL.'" x2="'.($w - $padR).'" y1="'.$yy.'" y2="'.$yy.'" stroke="#e2e8f0" stroke-dasharray="3 4"/>';
            $o .= '<text x="'.($padL - 8).'" y="'.($yy + 4).'" text-anchor="end" font-size="11" fill="#94a3b8">'.self::compact($v).'</text>';
        }
        foreach (array_values($values) as $i => $v) {
            $cx = $padL + $slot * ($i + 0.5);
            $top = $y($v);
            $fill = $i === $n - 1 ? $highlight : $color;
            $o .= '<rect x="'.round($cx - $bw / 2, 1).'" y="'.round($top, 1).'" width="'.round($bw, 1).'" height="'.round(max(0, $h - $padB - $top), 1).'" rx="4" fill="'.$fill.'"/>';
            $o .= '<text x="'.round($cx, 1).'" y="'.round($top - 7, 1).'" text-anchor="middle" font-size="11" font-weight="600" fill="#334155">'.self::compact($v).'</text>';
            $o .= '<text x="'.round($cx, 1).'" y="'.($h - 8).'" text-anchor="middle" font-size="11" fill="#64748b">'.e($labels[$i] ?? '').'</text>';
        }
        $o .= '</svg>';

        return new HtmlString($o);
    }

    /** @param array<int, array{label: string, value: float|int, color?: string}> $segments */
    public static function donut(array $segments, string $center = '', string $sub = '', int $size = 200, int $stroke = 34): HtmlString
    {
        $total = array_sum(array_column($segments, 'value')) ?: 1;
        $r = ($size - $stroke) / 2;
        $c = 2 * M_PI * $r;
        $mid = $size / 2;
        $o = '<svg class="chart-svg" width="'.$size.'" height="'.$size.'" viewBox="0 0 '.$size.' '.$size.'" xmlns="http://www.w3.org/2000/svg" role="img">';
        $o .= '<circle cx="'.$mid.'" cy="'.$mid.'" r="'.$r.'" fill="none" stroke="#f1f5f9" stroke-width="'.$stroke.'"/>';
        $offset = 0;
        foreach ($segments as $i => $s) {
            $len = $c * $s['value'] / $total;
            if ($len <= 0) {
                continue;
            }
            $color = $s['color'] ?? self::COLORS[$i % 7];
            $o .= '<circle cx="'.$mid.'" cy="'.$mid.'" r="'.$r.'" fill="none" stroke="'.$color.'" stroke-width="'.$stroke.'" stroke-dasharray="'.round($len - 1.5, 2).' '.round($c - $len + 1.5, 2).'" stroke-dashoffset="'.round(-$offset, 2).'" transform="rotate(-90 '.$mid.' '.$mid.')"/>';
            $offset += $len;
        }
        if ($center !== '') {
            $o .= '<text x="'.$mid.'" y="'.($mid + ($sub !== '' ? 2 : 7)).'" text-anchor="middle" font-size="24" font-weight="700" fill="#0f172a">'.e($center).'</text>';
            if ($sub !== '') {
                $o .= '<text x="'.$mid.'" y="'.($mid + 20).'" text-anchor="middle" font-size="12" fill="#64748b">'.e($sub).'</text>';
            }
        }
        $o .= '</svg>';

        return new HtmlString($o);
    }

    /** @param array<int, float|int> $values */
    public static function sparkline(array $values, string $color = '#10b981', int $w = 220, int $h = 56): HtmlString
    {
        $values = array_values($values) ?: [0, 0];
        if (count($values) < 2) {
            $values[] = $values[0];
        }
        $min = min($values);
        $max = max($values);
        $span = ($max - $min) ?: 1;
        $n = count($values);
        $pts = [];
        foreach ($values as $i => $v) {
            $pts[] = [$w * $i / ($n - 1), 4 + ($h - 8) * (1 - ($v - $min) / $span)];
        }
        $uid = self::uid();
        $path = self::smooth($pts);
        $o = '<svg class="chart-svg w-full h-auto" viewBox="0 0 '.$w.' '.$h.'" preserveAspectRatio="none" xmlns="http://www.w3.org/2000/svg"><defs><linearGradient id="'.$uid.'" x1="0" x2="0" y1="0" y2="1"><stop offset="0" stop-color="'.$color.'" stop-opacity="0.2"/><stop offset="1" stop-color="'.$color.'" stop-opacity="0"/></linearGradient></defs>';
        $o .= '<path d="'.$path.' L'.$w.','.$h.' L0,'.$h.' Z" fill="url(#'.$uid.')"/><path d="'.$path.'" fill="none" stroke="'.$color.'" stroke-width="2" stroke-linecap="round" vector-effect="non-scaling-stroke"/></svg>';

        return new HtmlString($o);
    }
}
