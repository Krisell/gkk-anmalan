<?php

test('an iPhone gets a start image that is exactly as big as its screen', function () {
    $html = $this->get('/login')->assertOk()->getContent();
    \preg_match_all('/<link rel="apple-touch-startup-image" href="([^"]+)" media="\(device-width: (\d+)px\) and \(device-height: (\d+)px\) and \(-webkit-device-pixel-ratio: (\d)\)/', $html, $images, PREG_SET_ORDER);

    expect($images)->toHaveCount(12);

    foreach ($images as [, $address, $width, $height, $scale]) {
        expect(\array_slice(\getimagesize(public_path($address)), 0, 2))->toBe([$width * $scale, $height * $scale]);
    }

    // Without Apple's own tag the iPhone ignores the images.
    expect($html)->toContain('<meta name="apple-mobile-web-app-capable" content="yes">');
});
