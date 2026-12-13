<?php
declare(strict_types=1);

/**
 * Generate the illustrative gallery artwork used by the demo seed.
 * Run: php database/generate-artwork.php
 */

$out = dirname(__DIR__) . '/public/assets/img/shops';
if (!is_dir($out) && !mkdir($out, 0775, true)) {
    fwrite(STDERR, "Unable to create {$out}\n");
    exit(1);
}

$barberPalettes = [
    ['#10241f', '#1d3a31', '#d8a657', '#f4e9d5'],
    ['#2a1714', '#43241d', '#d8a657', '#f6e7d6'],
    ['#141d27', '#243646', '#c9a15c', '#e8eef2'],
    ['#191919', '#2c2c2c', '#d0a35c', '#f3efe6'],
    ['#0f2f2b', '#1c4a43', '#e0b15e', '#eef3ec'],
    ['#2d2119', '#4a3527', '#d7a55f', '#f5ece0'],
];

$salonPalettes = [
    ['#f2ded6', '#e7c6be', '#8c5b4f', '#4a2f2a'],
    ['#e9e3f3', '#d8cbea', '#6e5a8e', '#3a3050'],
    ['#e2e9dd', '#cbd8c3', '#5b7150', '#2d3b27'],
    ['#f5ead8', '#ead9bd', '#9a7640', '#4b3a1f'],
    ['#dfe8ee', '#c6d6e2', '#4c687b', '#273a46'],
    ['#f7e3d6', '#f0cdb9', '#a4603d', '#4f2e1d'],
];

function art_svg(array $palette, bool $barber, int $variant): string
{
    [$bg1, $bg2, $accent, $ink] = $palette;
    $isDark = $barber;
    $width = 1200;
    $height = 800;

    ob_start();
    ?>
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 <?= $width ?> <?= $height ?>" width="<?= $width ?>" height="<?= $height ?>" role="img">
  <defs>
    <linearGradient id="bg" x1="0" y1="0" x2="1" y2="1">
      <stop offset="0" stop-color="<?= $bg1 ?>"/>
      <stop offset="1" stop-color="<?= $bg2 ?>"/>
    </linearGradient>
    <radialGradient id="glow" cx="0.7" cy="0.3" r="0.7">
      <stop offset="0" stop-color="<?= $accent ?>" stop-opacity=".45"/>
      <stop offset="1" stop-color="<?= $accent ?>" stop-opacity="0"/>
    </radialGradient>
    <pattern id="lines" width="26" height="26" patternUnits="userSpaceOnUse" patternTransform="rotate(45)">
      <line x1="0" y1="0" x2="0" y2="26" stroke="<?= $ink ?>" stroke-opacity="<?= $isDark ? '.055' : '.07' ?>" stroke-width="1"/>
    </pattern>
    <filter id="grain">
      <feTurbulence type="fractalNoise" baseFrequency="0.9" numOctaves="2" stitchTiles="stitch"/>
      <feColorMatrix type="saturate" values="0"/>
      <feComponentTransfer><feFuncA type="linear" slope="0.045"/></feComponentTransfer>
    </filter>
    <filter id="soft"><feGaussianBlur stdDeviation="40"/></filter>
  </defs>

  <rect width="<?= $width ?>" height="<?= $height ?>" fill="url(#bg)"/>
  <rect width="<?= $width ?>" height="<?= $height ?>" fill="url(#lines)"/>
  <rect width="<?= $width ?>" height="<?= $height ?>" fill="url(#glow)"/>

  <?php if ($barber): ?>
    <!-- Barber pole stripes -->
    <g opacity=".16" transform="rotate(18 930 250)">
      <?php for ($i = 0; $i < 12; $i++): ?>
        <rect x="<?= 760 + ($i * 22) ?>" y="-120" width="<?= 10 + ($i % 3) * 6 ?>" height="760" fill="<?= $accent ?>"/>
      <?php endfor; ?>
    </g>
    <!-- Arch -->
    <path d="M760 650V300c0-140 110-250 250-250s250 110 250 250v350" fill="none" stroke="<?= $accent ?>" stroke-opacity=".5" stroke-width="2"/>
    <!-- Scissors -->
    <g transform="translate(850 280) rotate(<?= -12 + $variant * 4 ?>)" fill="none" stroke="<?= $ink ?>" stroke-width="9" stroke-linecap="round" stroke-linejoin="round" opacity=".92">
      <circle cx="0" cy="0" r="42"/>
      <circle cx="0" cy="150" r="42"/>
      <path d="M60 30 218 155M155 145 300 300M55 120 122 82"/>
    </g>
  <?php else: ?>
    <!-- Soft organic shapes -->
    <ellipse cx="930" cy="260" rx="310" ry="290" fill="<?= $accent ?>" opacity=".14" filter="url(#soft)"/>
    <g fill="none" stroke="<?= $accent ?>" stroke-width="3" opacity=".55">
      <circle cx="955" cy="300" r="160"/>
      <circle cx="955" cy="300" r="220" stroke-dasharray="2 14"/>
    </g>
    <!-- Sparkle / flower -->
    <g transform="translate(955 300)" fill="<?= $ink ?>" opacity=".9">
      <path d="M0-150c22 84 66 128 150 150-84 22-128 66-150 150-22-84-66-128-150-150 84-22 128-66 150-150Z"/>
      <circle cx="0" cy="0" r="34" fill="<?= $accent ?>"/>
    </g>
    <g stroke="<?= $ink ?>" stroke-width="2" opacity=".45" fill="none">
      <path d="M700 600c80-40 150-40 230 0"/>
      <path d="M730 630c60-28 120-28 180 0"/>
    </g>
  <?php endif; ?>

  <!-- Frame -->
  <rect x="48" y="48" width="<?= $width - 96 ?>" height="<?= $height - 96 ?>" fill="none" stroke="<?= $ink ?>" stroke-opacity=".16"/>

  <!-- Text -->
  <g fill="<?= $ink ?>">
    <text x="92" y="140" font-family="Arial, Helvetica, sans-serif" font-size="18" letter-spacing="7" opacity=".7">MATI CITY · DAVAO ORIENTAL</text>
    <text x="86" y="590" font-family="Georgia, 'Times New Roman', serif" font-size="<?= $barber ? 112 : 96 ?>" letter-spacing="-2">
      <?= $barber ? 'BARBER CO.' : 'BEAUTY STUDIO' ?>
    </text>
    <text x="92" y="654" font-family="Arial, Helvetica, sans-serif" font-size="24" letter-spacing="4" opacity=".65">
      <?= $barber ? 'CUTS  ·  SHAVES  ·  GROOMING' : 'HAIR  ·  COLOUR  ·  SPA' ?>
    </text>
  </g>
  <line x1="92" y1="690" x2="<?= 420 + $variant * 40 ?>" y2="690" stroke="<?= $accent ?>" stroke-width="4"/>
  <g fill="<?= $ink ?>" opacity=".55">
    <text x="92" y="730" font-family="Arial, Helvetica, sans-serif" font-size="16" letter-spacing="3">EST. 20<?= 20 + ($variant % 6) ?></text>
    <text x="1000" y="730" font-family="Arial, Helvetica, sans-serif" font-size="16" letter-spacing="3">NO. <?= str_pad((string) ($variant + 1), 2, '0', STR_PAD_LEFT) ?></text>
  </g>

  <rect width="<?= $width ?>" height="<?= $height ?>" filter="url(#grain)" opacity=".55"/>
</svg>
    <?php
    return (string) ob_get_clean();
}

foreach ($barberPalettes as $i => $palette) {
    $file = $out . '/barbershop-' . str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT) . '.svg';
    file_put_contents($file, art_svg($palette, true, $i));
    echo "Wrote " . basename($file) . PHP_EOL;
}

foreach ($salonPalettes as $i => $palette) {
    $file = $out . '/salon-' . str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT) . '.svg';
    file_put_contents($file, art_svg($palette, false, $i));
    echo "Wrote " . basename($file) . PHP_EOL;
}

// Neutral placeholder
$placeholder = <<<'SVG'
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1200 800" width="1200" height="800">
  <defs>
    <linearGradient id="g" x1="0" y1="0" x2="1" y2="1">
      <stop offset="0" stop-color="#15251f"/><stop offset="1" stop-color="#2b3d34"/>
    </linearGradient>
  </defs>
  <rect width="1200" height="800" fill="url(#g)"/>
  <g fill="none" stroke="#d8a657" stroke-width="6" stroke-linecap="round" stroke-linejoin="round" opacity=".8" transform="translate(600 360)">
    <circle cx="-70" cy="-70" r="48"/><circle cx="-70" cy="70" r="48"/>
    <path d="M-30-38 190 140M125 128 260 260M-36 32 10 8"/>
  </g>
  <text x="600" y="600" text-anchor="middle" fill="#f4e9d5" font-family="Georgia, serif" font-size="52">Barbershop &amp; Salon Locator</text>
  <text x="600" y="650" text-anchor="middle" fill="#d8a657" font-family="Arial, sans-serif" font-size="22" letter-spacing="6">MATI CITY · DAVAO ORIENTAL</text>
</svg>
SVG;
file_put_contents(dirname(__DIR__) . '/public/assets/img/shop-placeholder.svg', $placeholder);
echo "Wrote shop-placeholder.svg" . PHP_EOL;
