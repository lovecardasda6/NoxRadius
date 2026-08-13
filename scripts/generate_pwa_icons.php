<?php

declare(strict_types=1);

// One-off generator (kept out of migrations): writes PWA icons using GD.
// Run from the repo root:  php scripts/generate_pwa_icons.php

$sizes = [192, 512];

foreach ($sizes as $size) {
    $dim = (int) $size;
    $img = imagecreatetruecolor($dim, $dim);

    // Background: slate-900 with a subtle diagonal brand accent.
    $bg = imagecolorallocate($img, 15, 23, 42);
    imagefill($img, 0, 0, $bg);

    $accent1 = imagecolorallocate($img, 22, 163, 74);
    $accent2 = imagecolorallocate($img, 37, 99, 235);

    // Rounded-corner style N letterform: two vertical bars + diagonal.
    $barW = (int) ($dim * 0.16);
    $barH = (int) ($dim * 0.55);
    $x0 = (int) ($dim * 0.22);
    $y0 = (int) ($dim * 0.24);
    $x1 = (int) ($dim * 0.62);
    $y1 = (int) ($dim * 0.24);

    // Left bar (green)
    imagefilledrectangle($img, $x0, $y0, $x0 + $barW, $y0 + $barH, $accent1);
    // Right bar (blue)
    imagefilledrectangle($img, $x1, $y0, $x1 + $barW, $y0 + $barH, $accent2);

    // Diagonal connecting top-right of left bar to bottom-left of right bar.
    $thickness = max(2, (int) ($dim * 0.1));
    $x2 = (int) ($dim * 0.78);
    $y2 = (int) ($dim * 0.24);
    $diagEndY = (int) ($dim * 0.79);
    for ($i = 0; $i < $thickness; $i++) {
        imageline($img, $x0 + $barW, $y0, $x2, $diagEndY + $i, $accent1);
    }

    $out = dirname(__DIR__) . '/assets/pwa/icon-' . $dim . '.png';
    imagepng($img, $out);
    imagedestroy($img);
    echo "wrote $out\n";
}