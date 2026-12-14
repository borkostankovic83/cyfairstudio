<?php

declare(strict_types=1);

function pricingFilePath(): string
{
    return dirname(__DIR__) . DIRECTORY_SEPARATOR . 'data' . DIRECTORY_SEPARATOR . 'pricing.json';
}

function pricingDefaults(): array
{
    return [
        'eyebrow' => 'CLEAR SCOPE. HONEST PRICING.',
        'heading' => 'A website that fits your business.',
        'intro' => 'Start with the package that feels closest to your goals. Every project is quoted clearly before work begins.',
        'plans' => [
            [
                'name' => 'Launch',
                'price' => '$699',
                'suffix' => 'starting at',
                'description' => 'A focused one-page website for a new business, event, or service.',
                'features' => [
                    'Custom one-page design',
                    'Mobile-friendly development',
                    'Contact form and basic SEO',
                    'Two rounds of revisions',
                ],
                'featured' => false,
                'button' => 'Choose Launch',
            ],
            [
                'name' => 'Local Business',
                'price' => '$1,299',
                'suffix' => 'starting at',
                'description' => 'A complete website that helps local customers understand and contact you.',
                'features' => [
                    'Up to five custom pages',
                    'Services, about, and contact pages',
                    'Mobile-friendly development',
                    'Basic SEO and performance setup',
                    'Two rounds of revisions',
                ],
                'featured' => true,
                'button' => 'Choose Local Business',
            ],
            [
                'name' => 'Custom',
                'price' => '$2,199',
                'suffix' => 'starting at',
                'description' => 'For growing businesses that need more pages, features, or custom PHP tools.',
                'features' => [
                    'Six to ten custom pages',
                    'Custom PHP features or integrations',
                    'Content planning support',
                    'Launch checklist and handoff',
                    'Three rounds of revisions',
                ],
                'featured' => false,
                'button' => 'Plan a custom site',
            ],
        ],
        'care' => [
            'name' => 'Website care',
            'price' => '$49/month',
            'description' => 'Optional ongoing support for updates, backups, security checks, and small content changes.',
        ],
    ];
}

function loadPricing(): array
{
    $path = pricingFilePath();
    if (!is_file($path)) {
        return pricingDefaults();
    }

    $contents = file_get_contents($path);
    $pricing = $contents === false ? null : json_decode($contents, true);
    if (!is_array($pricing) || !isset($pricing['plans']) || !is_array($pricing['plans'])) {
        error_log('Invalid pricing data at ' . $path);
        return pricingDefaults();
    }

    return $pricing;
}

function validatePricingInput(array $input): array
{
    $plans = [];
    $names = $input['plans'] ?? [];
    $prices = $input['prices'] ?? [];
    $descriptions = $input['descriptions'] ?? [];
    $featureSets = $input['features'] ?? [];

    if (!is_array($names) || count($names) !== 3) {
        throw new InvalidArgumentException('Pricing requires exactly three packages.');
    }

    for ($index = 0; $index < 3; $index++) {
        $name = trim((string) ($names[$index] ?? ''));
        $price = trim((string) ($prices[$index] ?? ''));
        $description = trim((string) ($descriptions[$index] ?? ''));
        $features = preg_split('/\r\n|\r|\n/', trim((string) ($featureSets[$index] ?? ''))) ?: [];
        $features = array_values(array_filter(array_map('trim', $features), static fn ($feature) => $feature !== ''));

        if ($name === '' || $price === '' || $description === '') {
            throw new InvalidArgumentException('Each package needs a name, price, and description.');
        }
        if (strlen($name) > 50 || strlen($price) > 30 || strlen($description) > 220) {
            throw new InvalidArgumentException('One of the package fields is too long.');
        }
        if (count($features) < 1 || count($features) > 8) {
            throw new InvalidArgumentException('Each package needs between one and eight features.');
        }
        foreach ($features as $feature) {
            if (strlen($feature) > 100) {
                throw new InvalidArgumentException('Keep each feature under 100 characters.');
            }
        }

        $plans[] = [
            'name' => $name,
            'price' => $price,
            'suffix' => 'starting at',
            'description' => $description,
            'features' => $features,
            'featured' => $index === 1,
            'button' => $index === 2 ? 'Plan a custom site' : 'Choose ' . $name,
        ];
    }

    $carePrice = trim((string) ($input['care_price'] ?? ''));
    $careDescription = trim((string) ($input['care_description'] ?? ''));
    if ($carePrice === '' || $careDescription === '' || strlen($carePrice) > 30 || strlen($careDescription) > 220) {
        throw new InvalidArgumentException('Website care needs a short price and description.');
    }

    return [
        'eyebrow' => 'CLEAR SCOPE. HONEST PRICING.',
        'heading' => 'A website that fits your business.',
        'intro' => 'Start with the package that feels closest to your goals. Every project is quoted clearly before work begins.',
        'plans' => $plans,
        'care' => [
            'name' => 'Website care',
            'price' => $carePrice,
            'description' => $careDescription,
        ],
    ];
}

