<?php
// Store categories: group => [icon, [category, ...]]. A category can hold types: 'Washing Machine' => ['Front Load Washing Machine', ...].
// 'Name=slug' points to a category that already exists under another name, so it is reused instead of added twice.
// bin/update-db.php adds whatever is missing. It never renames, moves or deletes a category that is already placed.
return [
    'Cooling & Heating' => ['mode_fan', ['Air Conditioner (AC)=air-conditioners', 'Air Cooler', 'Ceiling Fan', 'Table Fan', 'Pedestal Fan', 'Wall Fan', 'Exhaust Fan', 'Tower Fan', 'Room Heater', 'Blower', 'Oil Filled Radiator', 'Geyser / Water Heater', 'Immersion Rod']],
    'Large Home Appliances' => ['local_laundry_service', [
        'Refrigerator=refrigerators' => ['Single Door Refrigerator', 'Double Door Refrigerator', 'Side-by-Side Refrigerator'],
        'Deep Freezer',
        'Washing Machine' => ['Semi Automatic Washing Machine', 'Fully Automatic Washing Machine', 'Front Load Washing Machine', 'Top Load Washing Machine'],
        'Clothes Dryer', 'Dishwasher']],
    'TV & Entertainment' => ['tv', ['LED TV=led-tvs', 'Smart TV', 'OLED / QLED TV', 'Android TV', 'TV Accessories', 'Set Top Box', 'DTH', 'Home Theater', 'Soundbar', 'Bluetooth Speaker', 'Party Speaker', 'Portable Speaker', 'Amplifier', 'Music System', 'DVD / Blu-ray Player', 'Headphones', 'Earphones', 'Wireless Earbuds']],
    'Kitchen Appliances' => ['blender', ['Microwave Oven=microwave-ovens', 'Home & Kitchen Appliances=home-kitchen-appliances', 'OTG (Oven Toaster Griller)', 'Electric Oven', 'Induction Cooktop', 'Electric Cooktop', 'Gas Stove=gas-stoves-cooktops', 'Built-in Hob', 'Gas Burner', 'Sunflame Burner', 'Kitchen Chimney', 'Mixer Grinder', 'Juicer', 'Food Processor', 'Hand Blender', 'Electric Kettle', 'Toaster', 'Sandwich Maker', 'Air Fryer', 'Rice Cooker', 'Electric Pressure Cooker', 'Coffee Maker', 'Tea Maker', 'Electric Tandoor', 'Popcorn Maker', 'Egg Boiler', 'Roti Maker', 'Atta Kneader', 'Water Dispenser']],
    'Water Purification' => ['water_drop', ['Water Purifier (RO)', 'Water Purifier (UV)', 'Water Purifier (UF)', 'Water Purifier (RO+UV)', 'Water Purifier Accessories', 'Water Softener']],
    'Cleaning & Utility' => ['vacuum', ['Vacuum Cleaner' => ['Wet & Dry Vacuum Cleaner', 'Robot Vacuum Cleaner'], 'Dry Iron', 'Steam Iron', 'Garment Steamer', 'Washing Machine Accessories', 'Sewing Machine', 'Electric Mop', 'Floor Cleaner']],
    'Air Quality' => ['air_purifier', ['Air Purifier', 'Dehumidifier', 'Humidifier']],
    'Power & Electrical' => ['bolt', ['Inverter', 'Battery', 'Inverter & Battery Combo', 'UPS', 'Voltage Stabilizer', 'AC Stabilizer', 'TV Stabilizer', 'Solar Panel', 'Solar Inverter', 'Solar Battery', 'Solar Accessories', 'Extension Board', 'Power Strip', 'Emergency Light', 'Rechargeable Light', 'Torch', 'LED Bulb', 'LED Tube Light', 'LED Panel Light', 'LED Strip Light', 'Electrical Switches', 'Wires & Cables', 'MCB / RCCB', 'Distribution Board']],
    'Lighting & Fans' => ['lightbulb', ['Decorative Lights', 'Outdoor Lights', 'Street Lights', 'Flood Lights', 'Table Lamp', 'Study Lamp', 'Night Lamp', 'Ceiling Light', 'Chandelier', 'Fan Accessories', 'Fan Regulator']],
    'Personal Care Appliances' => ['health_and_beauty', ['Hair Dryer', 'Hair Straightener', 'Hair Curler', 'Hair Clipper', 'Hair Trimmer', 'Electric Shaver', 'Electric Toothbrush', 'Epilator', 'Body Massager', 'Foot Massager', 'Weighing Scale', 'Grooming Kit']],
    'Computers & Accessories' => ['computer', ['Laptop', 'Desktop Computer', 'Monitor', 'Keyboard', 'Mouse', 'Printer', 'Scanner', 'Router', 'WiFi Extender', 'Webcam', 'External Hard Drive', 'Pen Drive', 'Memory Card', 'Computer Speakers', 'Laptop Accessories']],
    'Mobile & Accessories' => ['smartphone', ['Mobile Phone', 'Tablet', 'Smart Watch', 'Mobile Charger', 'Power Bank', 'USB Cable', 'Mobile Cover', 'Screen Protector', 'Mobile Holder', 'Bluetooth Headset']],
    'Security & Smart Devices' => ['videocam', ['CCTV Camera', 'DVR / NVR', 'Video Door Phone', 'Smart Door Lock', 'Biometric Device', 'Smart Home Devices', 'Smart Switch', 'Smart Plug', 'Motion Sensor', 'Video Doorbell']],
    'Other Electronics & Accessories' => ['cable', ['Electronic Accessories', 'TV Wall Mount', 'Remote Control', 'Batteries', 'Adapters', 'Connectors', 'HDMI Cable', 'Audio / Video Cable', 'Other']],
];
