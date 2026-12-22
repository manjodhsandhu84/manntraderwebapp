<?php
// Ready-made specification fields shown in the product form for a category (by its slug).
// Each field: name => [example, options]. Options: 'list' => suggestions, 'long' => true for a large box.
// They are saved as ordinary specification rows, and empty ones are skipped.
// To give another category its own fields, add a block with its slug.
const SPEC_TEMPLATES = [
    'air-conditioners' => [
        'General' => [
            'Type'               => ['Split AC', ['list' => ['Split AC', 'Window AC', 'Portable AC', 'Cassette AC']]],
            'Series'             => ['As printed on the box', []],
            'Colour'             => ['White', []],
            'Capacity (tonnage)' => ['1.5 Ton', ['list' => ['0.8 Ton', '1 Ton', '1.5 Ton', '2 Ton']]],
            'Technology'         => ['Inverter', ['list' => ['Inverter', 'Non-inverter']]],
            'Cooling capacity'   => ['5000 Watts', []],
            'Coverage area'      => ['110 to 160 sq ft', []],
        ],
        'Power' => [
            'Energy rating'            => ['3 Star', ['list' => ['1 Star', '2 Star', '3 Star', '4 Star', '5 Star']]],
            'ISEER rating'             => ['4.3', []],
            'Annual power consumption' => ['900 units', []],
        ],
        'AC features' => [
            'Turbo mode'          => ['Yes', ['list' => ['Yes', 'No']]],
            'Sleep mode'          => ['Yes', ['list' => ['Yes', 'No']]],
            'Auto restart'        => ['Yes', ['list' => ['Yes', 'No']]],
            'Air flow direction'  => ['2-way', ['list' => ['2-way', '4-way']]],
            'Swing type'          => ['2-way swing', ['list' => ['2-way swing', '4-way swing']]],
            'Ambient temperature' => ['Cools up to 52°C', []],
            'Filter type'         => ['Anti-dust filter', []],
            'Special features'    => ['One per line', ['long' => true]],
        ],
        'Build' => [
            'Compressor type' => ['Inverter compressor', ['list' => ['Inverter compressor', 'Rotary compressor']]],
            'Condenser'       => ['Anti-corrosive', []],
            'Coil type'       => ['100% copper', ['list' => ['100% copper', 'Aluminium']]],
            'Inverter'        => ['Yes', ['list' => ['Yes', 'No']]],
        ],
        'Item details' => [
            'Generic name'           => ['Air conditioner', ['list' => ['Air conditioner']]],
            'Country of origin'      => ['India', ['list' => ['India']]],
            'Country of manufacture' => ['India', ['list' => ['India']]],
            'Manufacturer'           => ['Company name', []],
            'Packer'                 => ['Company name', []],
            'Importer'               => ['Company name', []],
            'Item available date'    => ['05-10-2026', []],
        ],
        'Measurements' => [
            'Indoor unit (H x W x D)'  => ['320 x 925 x 240 mm', []],
            'Outdoor unit (H x W x D)' => ['595 x 835 x 300 mm', []],
        ],
        'Offers' => [
            'Bank offer'     => ['Leave empty if there is no offer', []],
            'Exchange offer' => ['Leave empty if there is no offer', []],
        ],
        'Additional information' => [
            'Installation charges'  => ['Free, or the amount the customer pays', []],
            "What's in the box"     => ['Indoor unit, outdoor unit, remote control, copper pipe, user manual', ['long' => true]],
            'Warranty'              => ['What is covered, for how long, and what is not', ['long' => true]],
            'Demo and installation' => ['Who installs it and how soon after delivery', ['long' => true]],
        ],
    ],
];

// Splits saved rows [[group, name, value], ...] into [template values by lower-case name, remaining rows].
function spec_split(array $rows, string $categorySlug): array {
    $names = [];
    foreach (SPEC_TEMPLATES[$categorySlug] ?? [] as $fields) foreach ($fields as $name => $_) $names[strtolower($name)] = true;
    $values = []; $rest = [];
    foreach ($rows as $r) {
        $k = strtolower($r[1]);
        if (isset($names[$k]) && !isset($values[$k])) $values[$k] = $r[2]; else $rest[] = $r;
    }
    return [$values, $rest];
}

// Longest value the database accepts. Older databases allow 255 until bin/update-db.php is run.
function spec_value_max(PDO $pdo): int {
    static $max = null;
    if ($max === null) {
        $n = $pdo->query("SELECT CHARACTER_MAXIMUM_LENGTH FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'product_specifications' AND COLUMN_NAME = 'spec_value'")->fetchColumn();
        $max = min(3000, (int)$n ?: 255);
    }
    return $max;
}
