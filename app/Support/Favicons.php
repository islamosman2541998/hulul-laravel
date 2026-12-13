<?php

namespace App\Support;

use App\Settings\BrandingSettings;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Icons made from one square image (spec 6.1): favicon.ico (16, 32, 48), PNG 16/32/48/192/512,
 * apple-touch-icon 180 (on the brand color, iOS does not like transparency). Saved under branding/icons
 * on the public disk; favicon.ico is also copied to public/ so /favicon.ico works without PHP.
 */
class Favicons
{
    public const DIR = 'branding/icons';

    public const PNG_SIZES = [16, 32, 48, 96, 192, 512];

    /** Builds every icon from the uploaded source (or the bundled mark when there is none). */
    public static function generate(): void
    {
        $branding = app(BrandingSettings::class);
        $src = self::load($branding->favicon);
        $disk = Storage::disk('public');
        $disk->makeDirectory(self::DIR);

        $ico = [];
        foreach (self::PNG_SIZES as $size) {
            $png = self::png(self::resize($src, $size));
            $disk->put(self::DIR."/icon-{$size}.png", $png);
            if ($size <= 48) {
                $ico[$size] = $png;
            }
        }
        // a logo on a transparent square gets a margin; an image that is already a full app icon is used as it is
        $pad = self::fillsSquare($src) ? 0 : 18;
        $disk->put(self::DIR.'/apple-touch-icon.png', self::png(self::resize($src, 180, $branding->theme_color, $pad)));
        $disk->put(self::DIR.'/favicon.ico', self::ico($ico));
        if (! app()->runningUnitTests()) {
            @copy($disk->path(self::DIR.'/favicon.ico'), public_path('favicon.ico'));
        }
        imagedestroy($src);

        $branding->favicon_version = Str::lower(Str::random(8));
        $branding->save();
    }

    public static function url(string $file): string
    {
        $v = app(BrandingSettings::class)->favicon_version;

        return Storage::disk('public')->url(self::DIR.'/'.$file).($v ? '?v='.$v : '');
    }

    public static function exists(): bool
    {
        return Storage::disk('public')->exists(self::DIR.'/icon-512.png');
    }

    /** The source image: the upload, or a square made from the bundled mark on the brand navy. */
    private static function load(?string $path): \GdImage
    {
        if ($path) {
            $data = str_starts_with($path, 'http') ? @file_get_contents($path) : Storage::disk('public')->get($path);
            $img = $data ? @imagecreatefromstring($data) : false;
            if ($img) {
                return $img;
            }
        }
        $mark = imagecreatefrompng(public_path('assets/img/mark-white.png'));
        $s = 512;
        $img = imagecreatetruecolor($s, $s);
        imagefill($img, 0, 0, imagecolorallocate($img, 0x0B, 0x03, 0x40));
        $w = 330;
        $h = (int) round(imagesy($mark) * $w / imagesx($mark));
        imagecopyresampled($img, $mark, (int) (($s - $w) / 2), (int) (($s - $h) / 2), 0, 0, $w, $h, imagesx($mark), imagesy($mark));
        imagedestroy($mark);

        return $img;
    }

    /** True when the middle of every edge is opaque: the image is a full icon (maybe with rounded corners), not a logo on a transparent background. */
    private static function fillsSquare(\GdImage $img): bool
    {
        $w = imagesx($img);
        $h = imagesy($img);
        foreach ([[intdiv($w, 2), 1], [intdiv($w, 2), $h - 2], [1, intdiv($h, 2)], [$w - 2, intdiv($h, 2)]] as [$x, $y]) {
            if ((imagecolorat($img, $x, $y) >> 24 & 0x7F) > 20) {
                return false;
            }
        }

        return true;
    }

    /** Square copy at $size; a non-square source is centered. Optional background and padding. */
    private static function resize(\GdImage $src, int $size, ?string $bg = null, int $pad = 0): \GdImage
    {
        $out = imagecreatetruecolor($size, $size);
        imagesavealpha($out, true);
        if ($bg && preg_match('/^#?([0-9a-f]{6})$/i', $bg, $m)) {
            imagefill($out, 0, 0, imagecolorallocate($out, ...array_map('hexdec', str_split($m[1], 2))));
        } else {
            imagealphablending($out, false);
            imagefill($out, 0, 0, imagecolorallocatealpha($out, 0, 0, 0, 127));
            imagealphablending($out, true);
        }
        $sw = imagesx($src);
        $sh = imagesy($src);
        $inner = $size - 2 * $pad;
        $scale = min($inner / $sw, $inner / $sh);
        $w = (int) round($sw * $scale);
        $h = (int) round($sh * $scale);
        imagecopyresampled($out, $src, (int) (($size - $w) / 2), (int) (($size - $h) / 2), 0, 0, $w, $h, $sw, $sh);

        return $out;
    }

    private static function png(\GdImage $img): string
    {
        ob_start();
        imagepng($img, null, 9);
        imagedestroy($img);

        return (string) ob_get_clean();
    }

    /** ICO file holding PNG images (supported by every current browser). @param array<int, string> $pngs */
    private static function ico(array $pngs): string
    {
        if (! $pngs) {
            throw new RuntimeException('No icon sizes.');
        }
        $head = pack('vvv', 0, 1, count($pngs));
        $dir = '';
        $body = '';
        $offset = 6 + 16 * count($pngs);
        foreach ($pngs as $size => $png) {
            $dir .= pack('CCCCvvVV', $size >= 256 ? 0 : $size, $size >= 256 ? 0 : $size, 0, 0, 1, 32, strlen($png), $offset);
            $body .= $png;
            $offset += strlen($png);
        }

        return $head.$dir.$body;
    }
}
