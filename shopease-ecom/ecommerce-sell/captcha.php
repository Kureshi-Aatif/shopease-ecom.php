<?php
// Buffer output so any accidental whitespace/warnings don't corrupt the image
ob_start();

// Start session cleanly
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Generate random CAPTCHA string (5 chars, unambiguous uppercase alphanumeric)
$chars   = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
$captcha = '';
for ($i = 0; $i < 5; $i++) {
    $captcha .= $chars[random_int(0, strlen($chars) - 1)];
}
$_SESSION['captcha'] = $captcha;

// Dimensions
$width  = 150;
$height = 50;

// Build SVG markup
$svg  = '<?xml version="1.0" encoding="UTF-8"?>';
$svg .= '<svg xmlns="http://www.w3.org/2000/svg" width="' . $width . '" height="' . $height . '" viewBox="0 0 ' . $width . ' ' . $height . '">';
$svg .= '<defs>';
$svg .= '  <linearGradient id="bgGrad" x1="0%" y1="0%" x2="100%" y2="100%">';
$svg .= '    <stop offset="0%" stop-color="#eef2ff" />';
$svg .= '    <stop offset="100%" stop-color="#c7d2fe" />';
$svg .= '  </linearGradient>';
$svg .= '  <filter id="shadow"><feDropShadow dx="1" dy="1" stdDeviation="1" flood-opacity="0.3"/></filter>';
$svg .= '</defs>';

// Background rectangle with rounded corners
$svg .= '<rect width="100%" height="100%" fill="url(#bgGrad)" rx="8" ry="8" stroke="#818cf8" stroke-width="1.5"/>';

// Noise dots
for ($i = 0; $i < 45; $i++) {
    $cx    = random_int(5, $width - 5);
    $cy    = random_int(5, $height - 5);
    $r     = random_int(1, 2) + 0.5;
    $opacity = (random_int(3, 7)) / 10;
    $svg .= '<circle cx="' . $cx . '" cy="' . $cy . '" r="' . $r . '" fill="#6366f1" opacity="' . $opacity . '"/>';
}

// Noise lines (behind text)
$colors = ['#818cf8', '#a5b4fc', '#4f46e5', '#6366f1'];
for ($i = 0; $i < 4; $i++) {
    $x1    = random_int(5, 50);
    $y1    = random_int(5, $height - 5);
    $x2    = random_int($width - 50, $width - 5);
    $y2    = random_int(5, $height - 5);
    $color = $colors[array_rand($colors)];
    $sw    = random_int(1, 2);
    $svg  .= '<line x1="' . $x1 . '" y1="' . $y1 . '" x2="' . $x2 . '" y2="' . $y2 . '" stroke="' . $color . '" stroke-width="' . $sw . '" opacity="0.6"/>';
}

// Distorted wave line over captcha text
$pathD = 'M ' . random_int(5, 20) . ' ' . random_int(15, 35) . ' Q ' . ($width / 2) . ' ' . random_int(5, 45) . ' ' . random_int($width - 20, $width - 5) . ' ' . random_int(15, 35);
$svg  .= '<path d="' . $pathD . '" fill="none" stroke="#4338ca" stroke-width="1.5" opacity="0.4"/>';

// Render text characters with jitter, scale & rotation
$charCount = strlen($captcha);
$spacing   = ($width - 20) / $charCount;

for ($i = 0; $i < $charCount; $i++) {
    $char    = $captcha[$i];
    $x       = 15 + ($i * $spacing) + random_int(-3, 3);
    $y       = 33 + random_int(-3, 4);
    $angle   = random_int(-15, 15);
    $fontSize= random_int(22, 26);
    $colors  = ['#1e1b4b', '#3730a3', '#4338ca', '#312e81', '#1e293b'];
    $color   = $colors[$i % count($colors)];

    $svg .= '<text x="' . $x . '" y="' . $y . '" fill="' . $color . '" font-family="Segoe UI, Arial, sans-serif" font-weight="900" font-size="' . $fontSize . '" transform="rotate(' . $angle . ', ' . $x . ', ' . $y . ')" filter="url(#shadow)">' . htmlspecialchars($char) . '</text>';
}

$svg .= '</svg>';

// Clear buffer and send output
ob_end_clean();

header('Content-Type: image/svg+xml');
header('Cache-Control: no-cache, no-store, must-revalidate');
header('Pragma: no-cache');
header('Expires: 0');

echo $svg;
exit;
