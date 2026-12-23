<?php
// Ready-made specification fields shown in the product form.
// Each field: name => [example, options]. Options: 'list' => suggestions, 'long' => true for a large box.
// They are saved as ordinary specification rows, and empty ones are skipped.
//
// SPEC_CATEGORIES says which category (slug) uses which set in SPEC_TEMPLATES. Categories inside a listed one use the same set
// (Front Load Washing Machine uses Washing Machine), and everything else uses 'basic'.
// spec_template() adds the parts every product shares: item details, offers, what's in the box and warranty.
const YES_NO = ['list' => ['Yes', 'No']];
const STARS = ['list' => ['1 Star', '2 Star', '3 Star', '4 Star', '5 Star']];

const SPEC_CATEGORIES = [
    'air-conditioners' => 'ac', 'refrigerators' => 'fridge', 'washing-machine' => 'washer',
    'led-tvs' => 'tv', 'smart-tv' => 'tv', 'oled-qled-tv' => 'tv', 'android-tv' => 'tv',
    'microwave-ovens' => 'microwave', 'gas-stoves-cooktops' => 'stove', 'built-in-hob' => 'stove', 'gas-burner' => 'stove', 'sunflame-burner' => 'stove',
    'kitchen-chimney' => 'chimney', 'mixer-grinder' => 'mixer', 'geyser-water-heater' => 'geyser', 'air-cooler' => 'cooler',
    'ceiling-fan' => 'fan', 'table-fan' => 'fan', 'pedestal-fan' => 'fan', 'wall-fan' => 'fan', 'exhaust-fan' => 'fan', 'tower-fan' => 'fan',
    'water-purifier-ro' => 'purifier', 'water-purifier-uv' => 'purifier', 'water-purifier-uf' => 'purifier', 'water-purifier-ro-uv' => 'purifier',
];

// 'generic' is the example for Generic name, 'box' the example for What's in the box, 'install' whether installation fields apply.
const SPEC_TEMPLATES = [
    'ac' => ['generic' => 'Air conditioner', 'box' => 'Indoor unit, outdoor unit, remote control, copper pipe, user manual', 'install' => true, 'fields' => [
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
            'Energy rating'            => ['3 Star', STARS],
            'ISEER rating'             => ['4.3', []],
            'Annual power consumption' => ['900 units', []],
        ],
        'AC features' => [
            'Turbo mode'          => ['Yes', YES_NO],
            'Sleep mode'          => ['Yes', YES_NO],
            'Auto restart'        => ['Yes', YES_NO],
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
            'Inverter'        => ['Yes', YES_NO],
        ],
        'Measurements' => [
            'Indoor unit (H x W x D)'  => ['320 x 925 x 240 mm', []],
            'Outdoor unit (H x W x D)' => ['595 x 835 x 300 mm', []],
        ],
    ]],
    'fridge' => ['generic' => 'Refrigerator', 'box' => 'Refrigerator, ice tray, egg tray, user manual', 'install' => true, 'fields' => [
        'General' => [
            'Type'             => ['Double Door', ['list' => ['Single Door', 'Double Door', 'Triple Door', 'Side-by-Side', 'French Door']]],
            'Series'           => ['As printed on the box', []],
            'Colour'           => ['Shiny Steel', []],
            'Capacity (litres)' => ['253 L', []],
            'Fresh food capacity' => ['190 L', []],
            'Freezer capacity' => ['63 L', []],
            'Suitable for'     => ['Family of 3 to 4', ['list' => ['1 to 2 people', 'Family of 3 to 4', 'Family of 5 or more']]],
        ],
        'Power' => [
            'Energy rating'            => ['3 Star', STARS],
            'Annual power consumption' => ['180 units', []],
            'Works on home inverter'   => ['Yes', YES_NO],
            'Runs without stabilizer'  => ['Yes, 100 to 300 V', []],
        ],
        'Cooling' => [
            'Defrost type'     => ['Frost free', ['list' => ['Frost free', 'Direct cool']]],
            'Compressor type'  => ['Inverter compressor', ['list' => ['Inverter compressor', 'Reciprocating compressor']]],
            'Convertible'      => ['Yes, 5 modes', []],
            'Refrigerant gas'  => ['R600a', []],
        ],
        'Inside' => [
            'Shelf material'   => ['Toughened glass', ['list' => ['Toughened glass', 'Wire', 'Plastic']]],
            'Number of shelves' => ['3', []],
            'Vegetable box'    => ['Yes, 25 L', []],
            'Base drawer'      => ['Yes', YES_NO],
            'Door lock'        => ['Yes', YES_NO],
            'Water dispenser'  => ['No', YES_NO],
            'Special features' => ['One per line', ['long' => true]],
        ],
        'Measurements' => ['Size (H x W x D)' => ['1555 x 555 x 637 mm', []], 'Weight' => ['45 kg', []]],
    ]],
    'washer' => ['generic' => 'Washing machine', 'box' => 'Washing machine, inlet pipe, drain pipe, user manual', 'install' => true, 'fields' => [
        'General' => [
            'Type'              => ['Fully automatic front load', ['list' => ['Fully automatic front load', 'Fully automatic top load', 'Semi automatic top load', 'Washer dryer']]],
            'Series'            => ['As printed on the box', []],
            'Colour'            => ['White', []],
            'Capacity (kg)'     => ['7 kg', ['list' => ['6 kg', '6.5 kg', '7 kg', '7.5 kg', '8 kg', '9 kg', '10 kg']]],
            'Suitable for'      => ['Family of 3 to 4', ['list' => ['1 to 2 people', 'Family of 3 to 4', 'Family of 5 or more']]],
        ],
        'Power' => [
            'Energy rating'     => ['5 Star', STARS],
            'Motor type'        => ['Inverter motor', ['list' => ['Inverter motor', 'Direct drive', 'Universal motor']]],
            'Power needed'      => ['230 V, 50 Hz', []],
        ],
        'Washing' => [
            'Spin speed'        => ['1200 rpm', []],
            'Wash programs'     => ['12', []],
            'Drum material'     => ['Stainless steel', ['list' => ['Stainless steel', 'Plastic']]],
            'Built-in heater'   => ['Yes', YES_NO],
            'Quick wash'        => ['Yes, 15 minutes', []],
            'Water level settings' => ['5', []],
            'Water use per wash' => ['60 L', []],
            'Dryer'             => ['Spin dry only', ['list' => ['Spin dry only', 'Heat dryer', 'No']]],
            'Child lock'        => ['Yes', YES_NO],
            'Display'           => ['LED', ['list' => ['LED', 'LCD', 'No']]],
            'Special features'  => ['One per line', ['long' => true]],
        ],
        'Measurements' => ['Size (H x W x D)' => ['850 x 600 x 560 mm', []], 'Weight' => ['60 kg', []]],
    ]],
    'tv' => ['generic' => 'Television', 'box' => 'TV, remote control, batteries, table stand, wall mount, user manual', 'install' => true, 'fields' => [
        'General' => [
            'Series'            => ['As printed on the box', []],
            'Colour'            => ['Black', []],
            'Launch year'       => ['2026', []],
        ],
        'Display' => [
            'Screen size'       => ['43 inch', ['list' => ['24 inch', '32 inch', '40 inch', '43 inch', '50 inch', '55 inch', '65 inch', '75 inch']]],
            'Resolution'        => ['4K Ultra HD (3840 x 2160)', ['list' => ['HD Ready (1366 x 768)', 'Full HD (1920 x 1080)', '4K Ultra HD (3840 x 2160)']]],
            'Panel type'        => ['LED', ['list' => ['LED', 'QLED', 'Mini LED', 'OLED']]],
            'Refresh rate'      => ['60 Hz', ['list' => ['60 Hz', '120 Hz', '144 Hz']]],
            'HDR support'       => ['HDR10', []],
        ],
        'Sound' => [
            'Sound output'      => ['20 W', []],
            'Number of speakers' => ['2', []],
            'Sound technology'  => ['Dolby Audio', []],
        ],
        'Smart features' => [
            'Smart TV'          => ['Yes', YES_NO],
            'Operating system'  => ['Google TV', ['list' => ['Google TV', 'Android TV', 'webOS', 'Tizen', 'Fire TV', 'VIDAA']]],
            'Built-in apps'     => ['As listed by the brand', []],
            'Voice control'     => ['Yes', YES_NO],
            'Screen mirroring'  => ['Yes', YES_NO],
            'RAM and storage'   => ['2 GB RAM, 16 GB storage', []],
        ],
        'Connections' => [
            'HDMI ports'        => ['3', []],
            'USB ports'         => ['2', []],
            'Wi-Fi'             => ['Yes, dual band', []],
            'Bluetooth'         => ['Yes', YES_NO],
            'Ethernet (LAN)'    => ['Yes', YES_NO],
        ],
        'Power' => ['Energy rating' => ['3 Star', STARS], 'Power consumption' => ['100 W', []]],
        'Measurements' => ['Size without stand (H x W x D)' => ['560 x 960 x 80 mm', []], 'Size with stand (H x W x D)' => ['620 x 960 x 220 mm', []], 'Weight' => ['8 kg', []], 'Wall mount size (VESA)' => ['200 x 200 mm', []]],
    ]],
    'microwave' => ['generic' => 'Microwave oven', 'box' => 'Microwave, glass turntable, starter kit, user manual', 'install' => false, 'fields' => [
        'General' => [
            'Type'              => ['Convection', ['list' => ['Solo', 'Grill', 'Convection']]],
            'Series'            => ['As printed on the box', []],
            'Colour'            => ['Black', []],
            'Capacity (litres)' => ['23 L', []],
            'Suitable for'      => ['Family of 3 to 4', ['list' => ['1 to 2 people', 'Family of 3 to 4', 'Family of 5 or more']]],
        ],
        'Cooking' => [
            'Microwave power'   => ['800 W', []],
            'Grill power'       => ['1000 W', []],
            'Convection power'  => ['1400 W', []],
            'Power levels'      => ['5', []],
            'Auto cook menus'   => ['100', []],
            'Temperature range' => ['40 to 200°C', []],
            'Defrost'           => ['Yes', YES_NO],
            'Timer'             => ['Up to 95 minutes', []],
        ],
        'Build' => [
            'Control type'      => ['Touch keypad', ['list' => ['Touch keypad', 'Knobs', 'Buttons']]],
            'Inside coating'    => ['Ceramic', ['list' => ['Ceramic', 'Stainless steel', 'Painted']]],
            'Turntable size'    => ['255 mm', []],
            'Child lock'        => ['Yes', YES_NO],
            'Special features'  => ['One per line', ['long' => true]],
        ],
        'Measurements' => ['Size (H x W x D)' => ['275 x 489 x 392 mm', []], 'Weight' => ['12 kg', []]],
    ]],
    'stove' => ['generic' => 'Gas stove', 'box' => 'Gas stove, pan supports, knobs, user manual', 'install' => true, 'fields' => [
        'General' => [
            'Type'              => ['Glass top gas stove', ['list' => ['Glass top gas stove', 'Stainless steel gas stove', 'Built-in hob', 'Gas burner']]],
            'Series'            => ['As printed on the box', []],
            'Colour'            => ['Black', []],
            'Burners'           => ['4', ['list' => ['1', '2', '3', '4', '5']]],
        ],
        'Cooking' => [
            'Burner sizes'      => ['1 large, 2 medium, 1 small', []],
            'Burner material'   => ['Brass', ['list' => ['Brass', 'Aluminium', 'Cast iron']]],
            'Ignition'          => ['Manual', ['list' => ['Manual', 'Auto ignition', 'Battery']]],
            'Gas type'          => ['LPG', ['list' => ['LPG', 'PNG', 'LPG and PNG']]],
            'Flame failure device' => ['No', YES_NO],
        ],
        'Build' => [
            'Top material'      => ['Toughened glass', ['list' => ['Toughened glass', 'Stainless steel']]],
            'Glass thickness'   => ['6 mm', []],
            'Pan support'       => ['Powder coated steel', []],
            'Drip tray'         => ['Stainless steel', []],
            'ISI certified'     => ['Yes', YES_NO],
            'Special features'  => ['One per line', ['long' => true]],
        ],
        'Measurements' => ['Size (H x W x D)' => ['130 x 600 x 520 mm', []], 'Weight' => ['9 kg', []]],
    ]],
    'chimney' => ['generic' => 'Kitchen chimney', 'box' => 'Chimney, duct pipe, mounting kit, user manual', 'install' => true, 'fields' => [
        'General' => [
            'Type'              => ['Wall mounted, filterless', ['list' => ['Wall mounted, filterless', 'Wall mounted, baffle filter', 'Island', 'Built-in']]],
            'Series'            => ['As printed on the box', []],
            'Colour'            => ['Black', []],
            'Width'             => ['60 cm', ['list' => ['60 cm', '75 cm', '90 cm']]],
            'Suitable for'      => ['2 to 4 burner stove', []],
        ],
        'Performance' => [
            'Suction power'     => ['1200 m³/hr', []],
            'Filter type'       => ['Filterless', ['list' => ['Filterless', 'Baffle filter', 'Cassette filter', 'Carbon filter']]],
            'Auto clean'        => ['Yes', YES_NO],
            'Control type'      => ['Touch and motion sensor', ['list' => ['Touch and motion sensor', 'Touch', 'Buttons']]],
            'Speed settings'    => ['3', []],
            'Noise level'       => ['58 dB', []],
            'Lights'            => ['2 LED lamps', []],
            'Power consumption' => ['180 W', []],
            'Special features'  => ['One per line', ['long' => true]],
        ],
        'Measurements' => ['Size (H x W x D)' => ['500 x 600 x 480 mm', []], 'Duct size' => ['150 mm', []], 'Weight' => ['14 kg', []]],
    ]],
    'mixer' => ['generic' => 'Mixer grinder', 'box' => 'Main unit, jars, lids, spatula, user manual', 'install' => false, 'fields' => [
        'General' => ['Type' => ['Mixer grinder', ['list' => ['Mixer grinder', 'Juicer mixer grinder']]], 'Series' => ['As printed on the box', []], 'Colour' => ['White', []]],
        'Performance' => [
            'Power'             => ['750 W', ['list' => ['500 W', '600 W', '750 W', '1000 W']]],
            'Speed settings'    => ['3 with pulse', []],
            'Motor speed'       => ['18000 rpm', []],
            'Overload protection' => ['Yes', YES_NO],
        ],
        'Jars' => [
            'Number of jars'    => ['3', ['list' => ['2', '3', '4']]],
            'Jar sizes'         => ['1.5 L, 1 L, 0.4 L', []],
            'Jar material'      => ['Stainless steel', ['list' => ['Stainless steel', 'Polycarbonate']]],
            'Blade material'    => ['Stainless steel', []],
            'Special features'  => ['One per line', ['long' => true]],
        ],
        'Measurements' => ['Size (H x W x D)' => ['300 x 380 x 220 mm', []], 'Weight' => ['4 kg', []], 'Cord length' => ['1.2 m', []]],
    ]],
    'geyser' => ['generic' => 'Water heater', 'box' => 'Water heater, connection pipes, safety valve, user manual', 'install' => true, 'fields' => [
        'General' => [
            'Type'              => ['Storage', ['list' => ['Storage', 'Instant', 'Gas']]],
            'Series'            => ['As printed on the box', []],
            'Colour'            => ['White', []],
            'Capacity (litres)' => ['15 L', ['list' => ['3 L', '5 L', '6 L', '10 L', '15 L', '25 L']]],
            'Mounting'          => ['Vertical', ['list' => ['Vertical', 'Horizontal']]],
        ],
        'Performance' => [
            'Energy rating'     => ['5 Star', STARS],
            'Power'             => ['2000 W', []],
            'Tank material'     => ['Glass lined steel', ['list' => ['Glass lined steel', 'Stainless steel', 'Copper']]],
            'Heating element'   => ['Incoloy', []],
            'Maximum pressure'  => ['8 bar', []],
            'Suitable for high-rise' => ['Yes', YES_NO],
            'Temperature control' => ['Yes', YES_NO],
            'Safety features'   => ['One per line', ['long' => true]],
        ],
        'Measurements' => ['Size (H x W x D)' => ['400 x 340 x 340 mm', []], 'Weight' => ['8 kg', []]],
    ]],
    'cooler' => ['generic' => 'Air cooler', 'box' => 'Air cooler, castor wheels, user manual', 'install' => false, 'fields' => [
        'General' => [
            'Type'              => ['Desert', ['list' => ['Desert', 'Personal', 'Tower', 'Window']]],
            'Series'            => ['As printed on the box', []],
            'Colour'            => ['White', []],
            'Tank capacity'     => ['55 L', []],
            'Coverage area'     => ['Up to 400 sq ft', []],
        ],
        'Performance' => [
            'Air delivery'      => ['3000 m³/hr', []],
            'Air throw'         => ['12 m', []],
            'Cooling pads'      => ['Honeycomb', ['list' => ['Honeycomb', 'Wood wool']]],
            'Speed settings'    => ['3', []],
            'Power consumption' => ['190 W', []],
            'Works on home inverter' => ['Yes', YES_NO],
            'Ice chamber'       => ['Yes', YES_NO],
            'Auto water fill'   => ['Yes', YES_NO],
            'Remote control'    => ['No', YES_NO],
            'Special features'  => ['One per line', ['long' => true]],
        ],
        'Measurements' => ['Size (H x W x D)' => ['1100 x 600 x 420 mm', []], 'Weight' => ['14 kg', []]],
    ]],
    'fan' => ['generic' => 'Fan', 'box' => 'Motor, blades, fittings, user manual', 'install' => false, 'fields' => [
        'General' => ['Series' => ['As printed on the box', []], 'Colour' => ['Brown', []], 'Sweep size' => ['1200 mm', ['list' => ['200 mm', '300 mm', '400 mm', '600 mm', '900 mm', '1200 mm', '1400 mm']]], 'Number of blades' => ['3', []], 'Blade material' => ['Aluminium', ['list' => ['Aluminium', 'Plastic', 'Steel']]]],
        'Performance' => [
            'Motor type'        => ['BLDC', ['list' => ['BLDC', 'Induction']]],
            'Energy rating'     => ['5 Star', STARS],
            'Power consumption' => ['28 W', []],
            'Motor speed'       => ['350 rpm', []],
            'Air delivery'      => ['220 m³/min', []],
            'Speed settings'    => ['5', []],
            'Remote control'    => ['Yes', YES_NO],
            'Special features'  => ['One per line', ['long' => true]],
        ],
        'Measurements' => ['Weight' => ['4 kg', []]],
    ]],
    'purifier' => ['generic' => 'Water purifier', 'box' => 'Water purifier, filters, connection kit, user manual', 'install' => true, 'fields' => [
        'General' => ['Series' => ['As printed on the box', []], 'Colour' => ['Black', []], 'Tank capacity' => ['7 L', []], 'Mounting' => ['Wall or counter', ['list' => ['Wall or counter', 'Wall', 'Under sink']]]],
        'Purification' => [
            'Purification type' => ['RO + UV', ['list' => ['RO', 'UV', 'UF', 'RO + UV', 'RO + UV + UF']]],
            'Purification stages' => ['7', []],
            'Purifies per hour' => ['15 L', []],
            'Suitable water (TDS)' => ['Up to 2000 ppm', []],
            'Water source'      => ['Municipal, borewell and tanker', []],
            'TDS control'       => ['Yes', YES_NO],
            'Filter life'       => ['6000 L or 1 year', []],
            'Filter change alert' => ['Yes', YES_NO],
            'Power consumption' => ['60 W', []],
            'Special features'  => ['One per line', ['long' => true]],
        ],
        'Measurements' => ['Size (H x W x D)' => ['480 x 390 x 260 mm', []], 'Weight' => ['8 kg', []]],
    ]],
    'basic' => ['generic' => 'What the product is', 'box' => 'Main unit, accessories, user manual', 'install' => false, 'fields' => [
        'General' => [
            'Type'              => ['Kind of product', []],
            'Series'            => ['As printed on the box', []],
            'Colour'            => ['Black', []],
            'Size or capacity'  => ['As printed on the box', []],
            'Material'          => ['Plastic', []],
            'Power consumption' => ['100 W', []],
            'Special features'  => ['One per line', ['long' => true]],
        ],
        'Measurements' => ['Size (H x W x D)' => ['300 x 200 x 150 mm', []], 'Weight' => ['2 kg', []]],
    ]],
];

// The full field list for a set: its own groups, then the shared ones.
function spec_template(string $set): array {
    $t = SPEC_TEMPLATES[$set];
    $install = $t['install'] ? ['Installation charges' => ['Free, or the amount the customer pays', []]] : [];
    $demo = $t['install'] ? ['Demo and installation' => ['Who installs it and how soon after delivery', ['long' => true]]] : [];
    return $t['fields'] + [
        'Item details' => [
            'Generic name'           => [$t['generic'], $set === 'basic' ? [] : ['list' => [$t['generic']]]],
            'Country of origin'      => ['India', ['list' => ['India']]],
            'Country of manufacture' => ['India', ['list' => ['India']]],
            'Manufacturer'           => ['Company name', []],
            'Packer'                 => ['Company name', []],
            'Importer'               => ['Company name', []],
            'Item available date'    => ['05-10-2026', []],
        ],
        'Offers' => [
            'Bank offer'     => ['Leave empty if there is no offer', []],
            'Exchange offer' => ['Leave empty if there is no offer', []],
        ],
        'Additional information' => $install + [
            "What's in the box" => [$t['box'], ['long' => true]],
            'Warranty'          => ['What is covered, for how long, and what is not', ['long' => true]],
        ] + $demo,
    ];
}

// Which set each category uses: [category id => set]. $cats needs id, parent_id and slug.
function spec_sets(array $cats): array {
    $byId = array_column($cats, null, 'id'); $out = [];
    foreach ($byId as $id => $c) {
        $set = 'basic';
        for ($x = $c, $guard = 0; $x && $guard < 6; $x = $byId[$x['parent_id'] ?? 0] ?? null, $guard++)
            if (isset(SPEC_CATEGORIES[$x['slug']])) { $set = SPEC_CATEGORIES[$x['slug']]; break; }
        $out[$id] = $set;
    }
    return $out;
}

// Splits saved rows [[group, name, value], ...] into [values of the set's fields by lower-case name, remaining rows].
function spec_split(array $rows, ?string $set): array {
    $names = [];
    foreach ($set ? spec_template($set) : [] as $fields) foreach ($fields as $name => $_) $names[strtolower($name)] = true;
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
