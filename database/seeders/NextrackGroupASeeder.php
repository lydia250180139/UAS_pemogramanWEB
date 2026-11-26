<?php

namespace Database\Seeders;

use App\Models\AuditLog;
use App\Models\Carrier;
use App\Models\Location;
use App\Models\Notification;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Models\ShipmentItem;
use App\Models\SystemSetting;
use App\Models\TrackingEvent;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class NextrackGroupASeeder extends Seeder
{
    public function run(): void
    {
        $now = Carbon::now('UTC');

        // 1. Users (Admin, Operators, Customers)
        $admin = User::updateOrCreate(
            ['email' => 'admin@nextrack.io'],
            [
                'name' => 'Rafi Pratama (Admin)',
                'password' => Hash::make('AdminNextrack#2026'),
                'role' => User::ROLE_ADMIN,
                'company_name' => 'NEXTRACK Global HQ',
                'phone' => '+62-21-5550-0100',
                'country' => 'Indonesia',
                'is_active' => true,
            ]
        );

        $operator1 = User::updateOrCreate(
            ['email' => 'operator@nextrack.io'],
            [
                'name' => 'Siti Rahma (Lead Operator)',
                'password' => Hash::make('OperatorNextrack#2026'),
                'role' => User::ROLE_OPERATOR,
                'company_name' => 'NEXTRACK SEA Operations',
                'phone' => '+62-21-5550-0201',
                'country' => 'Indonesia',
                'is_active' => true,
            ]
        );

        $operator2 = User::updateOrCreate(
            ['email' => 'elena.vance@nextrack.io'],
            [
                'name' => 'Elena Vance (EU Customs Ops)',
                'password' => Hash::make('OperatorNextrack#2026'),
                'role' => User::ROLE_OPERATOR,
                'company_name' => 'NEXTRACK Europe Hub',
                'phone' => '+31-10-5550-0202',
                'country' => 'Netherlands',
                'is_active' => true,
            ]
        );

        $customer1 = User::updateOrCreate(
            ['email' => 'customer@nextrack.io'],
            [
                'name' => 'Budi Santoso',
                'password' => Hash::make('CustomerNextrack#2026'),
                'role' => User::ROLE_CUSTOMER,
                'company_name' => 'PT Nusantara Global Trade',
                'phone' => '+62-812-8800-1122',
                'country' => 'Indonesia',
                'is_active' => true,
            ]
        );

        $customer2 = User::updateOrCreate(
            ['email' => 'lin@sgprecision.sg'],
            [
                'name' => 'Marcus Lin',
                'password' => Hash::make('CustomerNextrack#2026'),
                'role' => User::ROLE_CUSTOMER,
                'company_name' => 'SG Precision Pte Ltd',
                'phone' => '+65-6789-4411',
                'country' => 'Singapore',
                'is_active' => true,
            ]
        );

        $customer3 = User::updateOrCreate(
            ['email' => 'ahmad@merdekacargo.my'],
            [
                'name' => 'Ahmad Zulkifli',
                'password' => Hash::make('CustomerNextrack#2026'),
                'role' => User::ROLE_CUSTOMER,
                'company_name' => 'Merdeka Export Sdn Bhd',
                'phone' => '+60-3-8821-7700',
                'country' => 'Malaysia',
                'is_active' => true,
            ]
        );

        // 2. System Settings (Group A Configuration)
        $settings = [
            ['key' => 'group_code', 'value' => 'A', 'description' => 'Assigned UAS scenario group'],
            ['key' => 'route_corridor', 'value' => 'Southeast Asia -> Europe', 'description' => 'Group A primary international trade lane'],
            ['key' => 'delay_threshold_hours', 'value' => '12', 'description' => 'Group A delay threshold in hours'],
            ['key' => 'primary_exception', 'value' => 'CUSTOMS_HOLD', 'description' => 'Group A primary exception focus'],
            ['key' => 'primary_kpi', 'value' => 'ON_TIME_DELIVERY_RATE', 'description' => 'Group A primary performance KPI'],
        ];

        foreach ($settings as $setting) {
            SystemSetting::updateOrCreate(
                ['key' => $setting['key']],
                ['value' => $setting['value'], 'description' => $setting['description'], 'updated_by' => $admin->id]
            );
        }

        // 3. Carriers
        $maersk = Carrier::updateOrCreate(
            ['code' => 'MAERSK'],
            [
                'name' => 'Maersk Line Asia-Europe',
                'contact_person' => 'Henrik Jensen',
                'email' => 'ops.asiaeurope@maersk-demo.example',
                'phone' => '+45-3363-3363',
                'address' => 'Esplanaden 50, 1263 Copenhagen, Denmark',
                'status' => 'ACTIVE',
            ]
        );

        $dhl = Carrier::updateOrCreate(
            ['code' => 'DHL-GF'],
            [
                'name' => 'DHL Global Forwarding',
                'contact_person' => 'Anja Weber',
                'email' => 'freight.eu@dhl-demo.example',
                'phone' => '+49-228-1820',
                'address' => 'Charles-de-Gaulle-Strasse 20, Bonn, Germany',
                'status' => 'ACTIVE',
            ]
        );

        $cma = Carrier::updateOrCreate(
            ['code' => 'CMA-CGM'],
            [
                'name' => 'CMA CGM Container Line',
                'contact_person' => 'Luc Moreau',
                'email' => 'corridor.sea@cmacgm-demo.example',
                'phone' => '+33-4-8891-9000',
                'address' => '4 Quai d\'Arenc, 13235 Marseille, France',
                'status' => 'ACTIVE',
            ]
        );

        $kuehne = Carrier::updateOrCreate(
            ['code' => 'KUEHNE'],
            [
                'name' => 'Kuehne+Nagel International',
                'contact_person' => 'Stefan Meyer',
                'email' => 'sea.ops@kuehne-demo.example',
                'phone' => '+41-44-786-9511',
                'address' => 'Dorfstrasse 50, Schindellegi, Switzerland',
                'status' => 'ACTIVE',
            ]
        );

        // 4. Locations (Consistent Geographic Coordinates)
        $jakarta = Location::updateOrCreate(
            ['name' => 'Tanjung Priok International Port'],
            [
                'city' => 'Jakarta',
                'country' => 'Indonesia',
                'country_code' => 'ID',
                'region' => 'SOUTHEAST_ASIA',
                'address' => 'Jl. Raya Pelabuhan No. 9, Tanjung Priok, Jakarta Utara',
                'latitude' => -6.1025000,
                'longitude' => 106.8806000,
                'location_type' => 'PORT',
            ]
        );

        $rotterdam = Location::updateOrCreate(
            ['name' => 'Port of Rotterdam Europort'],
            [
                'city' => 'Rotterdam',
                'country' => 'Netherlands',
                'country_code' => 'NL',
                'region' => 'EUROPE',
                'address' => 'Wilhelminakade 909, 3072 AP Rotterdam',
                'latitude' => 51.9244000,
                'longitude' => 4.4777000,
                'location_type' => 'PORT',
            ]
        );

        $singapore = Location::updateOrCreate(
            ['name' => 'PSA Tuas Mega Port'],
            [
                'city' => 'Singapore',
                'country' => 'Singapore',
                'country_code' => 'SG',
                'region' => 'SOUTHEAST_ASIA',
                'address' => '1 Harbour Drive, Singapore 117352',
                'latitude' => 1.2644000,
                'longitude' => 103.8220000,
                'location_type' => 'PORT',
            ]
        );

        $hamburg = Location::updateOrCreate(
            ['name' => 'Port of Hamburg Container Terminal'],
            [
                'city' => 'Hamburg',
                'country' => 'Germany',
                'country_code' => 'DE',
                'region' => 'EUROPE',
                'address' => 'Neuer Wandrahm 4, 20457 Hamburg',
                'latitude' => 53.5461000,
                'longitude' => 9.9661000,
                'location_type' => 'PORT',
            ]
        );

        $kl = Location::updateOrCreate(
            ['name' => 'Port Klang Logistics Gateway'],
            [
                'city' => 'Kuala Lumpur',
                'country' => 'Malaysia',
                'country_code' => 'MY',
                'region' => 'SOUTHEAST_ASIA',
                'address' => 'Jalan Pelabuhan Utara, 42000 Port Klang, Selangor',
                'latitude' => 3.1390000,
                'longitude' => 101.6869000,
                'location_type' => 'PORT',
            ]
        );

        $paris = Location::updateOrCreate(
            ['name' => 'Paris Roissy Cargo & Customs Hub'],
            [
                'city' => 'Paris',
                'country' => 'France',
                'country_code' => 'FR',
                'region' => 'EUROPE',
                'address' => 'Zone Cargo 4, Roissy-en-France, 95700 Paris',
                'latitude' => 49.0097000,
                'longitude' => 2.5479000,
                'location_type' => 'CUSTOMS_HUB',
            ]
        );

        $bangkok = Location::updateOrCreate(
            ['name' => 'Bangkok Chao Phraya Cargo Terminal'],
            [
                'city' => 'Bangkok',
                'country' => 'Thailand',
                'country_code' => 'TH',
                'region' => 'SOUTHEAST_ASIA',
                'address' => '444 Tarua Road, Khlong Toei, Bangkok 10110',
                'latitude' => 13.7563000,
                'longitude' => 100.5018000,
                'location_type' => 'PORT',
            ]
        );

        $amsterdam = Location::updateOrCreate(
            ['name' => 'Amsterdam Westpoort Logistics Center'],
            [
                'city' => 'Amsterdam',
                'country' => 'Netherlands',
                'country_code' => 'NL',
                'region' => 'EUROPE',
                'address' => 'De Ruijterkade 7, 1013 AA Amsterdam',
                'latitude' => 52.3676000,
                'longitude' => 4.9041000,
                'location_type' => 'DISTRIBUTION_CENTER',
            ]
        );

        $antwerp = Location::updateOrCreate(
            ['name' => 'Port of Antwerp-Bruges Terminal'],
            [
                'city' => 'Antwerp',
                'country' => 'Belgium',
                'country_code' => 'BE',
                'region' => 'EUROPE',
                'address' => 'Zaha Hadidplein 1, 2030 Antwerpen',
                'latitude' => 51.2194000,
                'longitude' => 4.4025000,
                'location_type' => 'PORT',
            ]
        );

        $london = Location::updateOrCreate(
            ['name' => 'London Gateway Maritime Hub'],
            [
                'city' => 'London',
                'country' => 'United Kingdom',
                'country_code' => 'GB',
                'region' => 'EUROPE',
                'address' => '1 London Gateway, Stanford-le-Hope, Essex',
                'latitude' => 51.5050000,
                'longitude' => 0.4530000,
                'location_type' => 'PORT',
            ]
        );

        $hcmc = Location::updateOrCreate(
            ['name' => 'Cat Lai Maritime Terminal'],
            [
                'city' => 'Ho Chi Minh City',
                'country' => 'Vietnam',
                'country_code' => 'VN',
                'region' => 'SOUTHEAST_ASIA',
                'address' => '1295B Nguyen Thi Dinh, Thu Duc City, HCMC',
                'latitude' => 10.7626000,
                'longitude' => 106.7917000,
                'location_type' => 'PORT',
            ]
        );

        // Clear shipments only if seeding fresh so repeated db:seed stays idempotent
        if (Shipment::count() > 0) {
            return;
        }

        // 5. Shipments & Realistic Group A Scenarios
        // 5.1 Jakarta -> Rotterdam (IN_TRANSIT + Active CUSTOMS_HOLD + 16h Delay)
        $s1 = Shipment::create([
            'shipment_number' => 'NXT-202611-0001',
            'customer_id' => $customer1->id,
            'operator_id' => $operator1->id,
            'carrier_id' => $maersk->id,
            'origin_location_id' => $jakarta->id,
            'destination_location_id' => $rotterdam->id,
            'cargo_type' => 'Industrial Electronics',
            'cargo_description' => 'Precision PLC control panels and industrial automation modules (20ft FCL container).',
            'weight' => 4200.00,
            'volume' => 24.50,
            'cargo_value' => 25000000,
            'cargo_currency' => 'IDR',
            'shipping_cost' => 250.00,
            'shipping_currency' => 'EUR',
            'expected_departure' => $now->copy()->subDays(14),
            'expected_arrival' => $now->copy()->addHours(10),
            'estimated_arrival' => $now->copy()->addHours(26),
            'actual_departure' => $now->copy()->subDays(14)->addHours(1),
            'actual_arrival' => null,
            'current_status' => Shipment::STATUS_IN_TRANSIT,
            'is_delayed' => true,
            'delay_hours' => 16.00,
            'delay_severity' => 'MEDIUM',
            'delay_reason' => 'Customs inspection hold at Rotterdam Europort Customs Clearance Gate (HS code verification).',
            'notes' => 'Primary Group A demonstration shipment experiencing active CUSTOMS_HOLD.',
        ]);

        $this->addItems($s1, [
            ['Industrial PLC Unit X400', 'PLC-X400-ID', '8537.10', 40, 65.00, 18000000, 'IDR'],
            ['High-Voltage Relay Bank', 'RLY-HV20', '8536.49', 80, 20.00, 7000000, 'IDR'],
        ]);

        $this->addEvents($s1, [
            ['CREATED', $now->copy()->subDays(16), 'Jakarta, Indonesia', -6.1025, 106.8806, 'Shipment order registered at Jakarta origin desk.', false, $operator1->id],
            ['BOOKED', $now->copy()->subDays(15), 'Tanjung Priok International Port, Jakarta', -6.1025, 106.8806, 'Vessel space confirmed with Maersk Line Asia-Europe (MV Nusantara Star).', false, $operator1->id],
            ['PICKED_UP', $now->copy()->subDays(14)->subHours(4), 'Cikarang Industrial Estate, Indonesia', -6.2830, 107.1450, 'Container sealed and picked up from shipper warehouse.', false, $operator1->id],
            ['IN_TRANSIT', $now->copy()->subDays(14)->addHours(1), 'PSA Tuas Mega Port, Singapore', 1.2644, 103.8220, 'Departed Southeast Asia transshipment hub bound for Europe.', false, $operator1->id],
            ['IN_TRANSIT', $now->copy()->subDays(6), 'Suez Canal Maritime Transit, Egypt', 31.2653, 32.3019, 'Cleared Suez Canal northbound convoy toward Mediterranean Sea.', false, $operator2->id],
            ['CUSTOMS_HOLD', $now->copy()->subHours(18), 'Port of Rotterdam Customs Gate, Netherlands', 51.9244, 4.4777, 'Placed under CUSTOMS_HOLD for secondary HS Code 8537.10 documentary verification.', true, $operator2->id],
        ]);

        ShipmentException::create([
            'shipment_id' => $s1->id,
            'exception_type' => ShipmentException::TYPE_CUSTOMS_HOLD,
            'severity' => 'MEDIUM',
            'status' => ShipmentException::STATUS_OPEN,
            'location_name' => 'Port of Rotterdam Customs Gate, Netherlands',
            'latitude' => 51.9244,
            'longitude' => 4.4777,
            'detected_at' => $now->copy()->subHours(18),
            'reason' => 'Dutch Customs requested additional Certificate of Origin & HS 8537.10 commercial invoice verification.',
            'reported_by' => $operator2->id,
        ]);

        // 5.2 Singapore -> Hamburg (DELIVERED On-Time!)
        $s2 = Shipment::create([
            'shipment_number' => 'NXT-202611-0002',
            'customer_id' => $customer2->id,
            'operator_id' => $operator1->id,
            'carrier_id' => $dhl->id,
            'origin_location_id' => $singapore->id,
            'destination_location_id' => $hamburg->id,
            'cargo_type' => 'Medical Diagnostics',
            'cargo_description' => 'Calibration optical sensors and laboratory diagnostic hardware.',
            'weight' => 980.50,
            'volume' => 6.40,
            'cargo_value' => 8500.00,
            'cargo_currency' => 'SGD',
            'shipping_cost' => 320.00,
            'shipping_currency' => 'EUR',
            'expected_departure' => $now->copy()->subDays(18),
            'expected_arrival' => $now->copy()->subDays(3),
            'estimated_arrival' => $now->copy()->subDays(3)->subHours(4),
            'actual_departure' => $now->copy()->subDays(18),
            'actual_arrival' => $now->copy()->subDays(3)->subHours(4),
            'current_status' => Shipment::STATUS_DELIVERED,
            'is_delayed' => false,
            'delay_hours' => 0,
            'delay_severity' => null,
            'delay_reason' => null,
        ]);

        $this->addItems($s2, [
            ['Optical Biosensor Array', 'OBS-SG-900', '9027.89', 15, 42.00, 6200.00, 'SGD'],
            ['Sterile Calibration Kit', 'SCK-120', '9027.90', 35, 10.00, 2300.00, 'SGD'],
        ]);

        $this->addEvents($s2, [
            ['CREATED', $now->copy()->subDays(20), 'Singapore, Singapore', 1.2644, 103.8220, 'Shipment order registered at Singapore origin desk.', false, $operator1->id],
            ['BOOKED', $now->copy()->subDays(19), 'PSA Tuas Mega Port, Singapore', 1.2644, 103.8220, 'Cargo booked with DHL Global Forwarding.', false, $operator1->id],
            ['PICKED_UP', $now->copy()->subDays(18)->subHours(3), 'Jurong Innovation Park, Singapore', 1.3329, 103.7024, 'Picked up from origin cleanroom facility.', false, $operator1->id],
            ['IN_TRANSIT', $now->copy()->subDays(18), 'Port of Colombo Transit, Sri Lanka', 6.9497, 79.8428, 'Vessel transited Indian Ocean corridor.', false, $operator1->id],
            ['IN_TRANSIT', $now->copy()->subDays(7), 'Port of Algeciras, Spain', 36.1312, -5.4429, 'Arrived at European Mediterranean gateway.', false, $operator2->id],
            ['DELIVERED', $now->copy()->subDays(3)->subHours(4), 'Port of Hamburg Container Terminal, Germany', 53.5461, 9.9661, 'Cleared German customs and delivered to Hamburg consignee 4 hours ahead of schedule.', false, $operator2->id],
        ]);

        // 5.3 Kuala Lumpur -> Paris (IN_TRANSIT + Delayed 6 hours -> LOW warning, below 12h Group A threshold)
        $s3 = Shipment::create([
            'shipment_number' => 'NXT-202611-0003',
            'customer_id' => $customer3->id,
            'operator_id' => $operator2->id,
            'carrier_id' => $cma->id,
            'origin_location_id' => $kl->id,
            'destination_location_id' => $paris->id,
            'cargo_type' => 'Semiconductor Components',
            'cargo_description' => 'Packaged IC wafers and microcontrollers for European assembly line.',
            'weight' => 1450.00,
            'volume' => 8.20,
            'cargo_value' => 12000.00,
            'cargo_currency' => 'MYR',
            'shipping_cost' => 280.00,
            'shipping_currency' => 'EUR',
            'expected_departure' => $now->copy()->subDays(10),
            'expected_arrival' => $now->copy()->addHours(18),
            'estimated_arrival' => $now->copy()->addHours(24),
            'actual_departure' => $now->copy()->subDays(10)->addHours(2),
            'actual_arrival' => null,
            'current_status' => Shipment::STATUS_IN_TRANSIT,
            'is_delayed' => false,
            'delay_hours' => 6.00,
            'delay_severity' => 'LOW',
            'delay_reason' => 'Minor feeder schedule adjustment (+6h, within Group A 12h tolerance threshold).',
        ]);

        $this->addItems($s3, [
            ['Microcontroller Tray Pack', 'MCU-MY-88', '8542.31', 200, 7.25, 12000.00, 'MYR'],
        ]);

        $this->addEvents($s3, [
            ['CREATED', $now->copy()->subDays(12), 'Kuala Lumpur, Malaysia', 3.1390, 101.6869, 'Order registered at Kuala Lumpur origin desk.', false, $operator1->id],
            ['BOOKED', $now->copy()->subDays(11), 'Port Klang Logistics Gateway, Malaysia', 3.1390, 101.6869, 'Confirmed booking with CMA CGM Container Line.', false, $operator1->id],
            ['PICKED_UP', $now->copy()->subDays(10)->subHours(2), 'Shah Alam Tech Zone, Malaysia', 3.0738, 101.5183, 'Loaded and sealed in climate-safe container.', false, $operator1->id],
            ['IN_TRANSIT', $now->copy()->subDays(4), 'Port of Marseille-Fos, France', 43.4050, 4.8630, 'Discharged at Marseille port; rail transfer to Paris Roissy (+6h minor ETA drift).', false, $operator2->id],
        ]);

        // 5.4 Bangkok -> Amsterdam (DELIVERED + Delayed exactly 12 hours -> Group A threshold!)
        $s4 = Shipment::create([
            'shipment_number' => 'NXT-202611-0004',
            'customer_id' => $customer1->id,
            'operator_id' => $operator2->id,
            'carrier_id' => $kuehne->id,
            'origin_location_id' => $bangkok->id,
            'destination_location_id' => $amsterdam->id,
            'cargo_type' => 'Textiles & Apparel',
            'cargo_description' => 'Export-grade woven technical fabrics and sustainable apparel.',
            'weight' => 3100.00,
            'volume' => 19.80,
            'cargo_value' => 480000.00,
            'cargo_currency' => 'THB',
            'shipping_cost' => 410.00,
            'shipping_currency' => 'EUR',
            'expected_departure' => $now->copy()->subDays(22),
            'expected_arrival' => $now->copy()->subDays(5),
            'estimated_arrival' => $now->copy()->subDays(5)->addHours(12),
            'actual_departure' => $now->copy()->subDays(22),
            'actual_arrival' => $now->copy()->subDays(5)->addHours(12),
            'current_status' => Shipment::STATUS_DELIVERED,
            'is_delayed' => true,
            'delay_hours' => 12.00,
            'delay_severity' => 'MEDIUM',
            'delay_reason' => 'Reached Group A 12-hour delay threshold due to customs document inspection queue at Amsterdam.',
        ]);

        $this->addItems($s4, [
            ['Technical Fabric Rolls', 'TH-TEX-500', '5407.52', 120, 25.80, 480000.00, 'THB'],
        ]);

        $this->addEvents($s4, [
            ['CREATED', $now->copy()->subDays(24), 'Bangkok, Thailand', 13.7563, 100.5018, 'Shipment registered for Bangkok-Amsterdam lane.', false, $operator1->id],
            ['BOOKED', $now->copy()->subDays(23), 'Bangkok Chao Phraya Terminal, Thailand', 13.7563, 100.5018, 'Booked with Kuehne+Nagel.', false, $operator1->id],
            ['PICKED_UP', $now->copy()->subDays(22)->subHours(3), 'Samut Prakan Export Park, Thailand', 13.5990, 100.5998, 'Cargo collected from textile mill.', false, $operator1->id],
            ['IN_TRANSIT', $now->copy()->subDays(21), 'PSA Tuas Mega Port, Singapore', 1.2644, 103.8220, 'Loaded on Europe-bound mother vessel.', false, $operator1->id],
            ['DELIVERED', $now->copy()->subDays(5)->addHours(12), 'Amsterdam Westpoort Logistics Center, Netherlands', 52.3676, 4.9041, 'Delivered 12 hours past expected arrival (Group A delay threshold triggered).', false, $operator2->id],
        ]);

        // 5.5 Jakarta -> Antwerp (DELIVERED + Delayed 28 hours -> HIGH severity + RESOLVED PORT_CONGESTION)
        $s5 = Shipment::create([
            'shipment_number' => 'NXT-202611-0005',
            'customer_id' => $customer1->id,
            'operator_id' => $operator1->id,
            'carrier_id' => $maersk->id,
            'origin_location_id' => $jakarta->id,
            'destination_location_id' => $antwerp->id,
            'cargo_type' => 'Coffee & Specialty Commodities',
            'cargo_description' => 'Vacuum-packed Indonesian Arabica green beans for European roasteries.',
            'weight' => 8500.00,
            'volume' => 28.00,
            'cargo_value' => 68500000,
            'cargo_currency' => 'IDR',
            'shipping_cost' => 540.00,
            'shipping_currency' => 'EUR',
            'expected_departure' => $now->copy()->subDays(35),
            'expected_arrival' => $now->copy()->subDays(16),
            'estimated_arrival' => $now->copy()->subDays(16)->addHours(28),
            'actual_departure' => $now->copy()->subDays(35),
            'actual_arrival' => $now->copy()->subDays(16)->addHours(28),
            'current_status' => Shipment::STATUS_DELIVERED,
            'is_delayed' => true,
            'delay_hours' => 28.00,
            'delay_severity' => 'HIGH',
            'delay_reason' => 'Berth congestion at Antwerp terminal caused a 28-hour unloading delay (>24h HIGH severity).',
        ]);

        $this->addItems($s5, [
            ['Sumatra Mandheling Green Beans (60kg Sack)', 'COF-SM-060', '0901.11', 140, 60.00, 68500000, 'IDR'],
        ]);

        $this->addEvents($s5, [
            ['CREATED', $now->copy()->subDays(37), 'Jakarta, Indonesia', -6.1025, 106.8806, 'Shipment registered.', false, $operator1->id],
            ['BOOKED', $now->copy()->subDays(36), 'Tanjung Priok International Port, Jakarta', -6.1025, 106.8806, 'Container booking confirmed.', false, $operator1->id],
            ['PICKED_UP', $now->copy()->subDays(35), 'Tanjung Priok International Port, Jakarta', -6.1025, 106.8806, 'Container gated in.', false, $operator1->id],
            ['IN_TRANSIT', $now->copy()->subDays(34), 'Port of Colombo, Sri Lanka', 6.9497, 79.8428, 'Transiting Indian Ocean.', false, $operator1->id],
            ['PORT_CONGESTION', $now->copy()->subDays(17), 'Port of Antwerp-Bruges Terminal, Belgium', 51.2194, 4.4025, 'Berth congestion delayed container discharge by 28 hours.', true, $operator2->id],
            ['DELIVERED', $now->copy()->subDays(16)->addHours(28), 'Port of Antwerp-Bruges Terminal, Belgium', 51.2194, 4.4025, 'Congestion cleared and cargo delivered to Antwerp consignee.', false, $operator2->id],
        ]);

        ShipmentException::create([
            'shipment_id' => $s5->id,
            'exception_type' => ShipmentException::TYPE_PORT_CONGESTION,
            'severity' => 'HIGH',
            'status' => ShipmentException::STATUS_RESOLVED,
            'location_name' => 'Port of Antwerp-Bruges Terminal, Belgium',
            'latitude' => 51.2194,
            'longitude' => 4.4025,
            'detected_at' => $now->copy()->subDays(17),
            'resolved_at' => $now->copy()->subDays(16)->addHours(20),
            'reason' => 'Peak seasonal container backlog at North Sea terminal.',
            'resolution_notes' => 'Re-assigned berth slot at Quay 1742 and completed discharge.',
            'reported_by' => $operator2->id,
            'resolved_by' => $operator2->id,
        ]);

        // 5.6 Singapore -> London (IN_TRANSIT + RESOLVED CUSTOMS_HOLD + GBP currency)
        $s6 = Shipment::create([
            'shipment_number' => 'NXT-202611-0006',
            'customer_id' => $customer2->id,
            'operator_id' => $operator2->id,
            'carrier_id' => $dhl->id,
            'origin_location_id' => $singapore->id,
            'destination_location_id' => $london->id,
            'cargo_type' => 'Aerospace & Precision Parts',
            'cargo_description' => 'CNC-machined titanium brackets and avionics mounts.',
            'weight' => 1620.00,
            'volume' => 7.50,
            'cargo_value' => 19200.00,
            'cargo_currency' => 'SGD',
            'shipping_cost' => 490.00,
            'shipping_currency' => 'GBP',
            'expected_departure' => $now->copy()->subDays(11),
            'expected_arrival' => $now->copy()->addDays(2),
            'estimated_arrival' => $now->copy()->addDays(2),
            'actual_departure' => $now->copy()->subDays(11),
            'actual_arrival' => null,
            'current_status' => Shipment::STATUS_IN_TRANSIT,
            'is_delayed' => false,
            'delay_hours' => 0,
            'delay_severity' => null,
        ]);

        $this->addItems($s6, [
            ['Titanium Avionics Bracket', 'AVB-TI-12', '8807.30', 180, 9.00, 19200.00, 'SGD'],
        ]);

        $this->addEvents($s6, [
            ['CREATED', $now->copy()->subDays(13), 'Singapore, Singapore', 1.2644, 103.8220, 'Order registered for UK lane.', false, $operator1->id],
            ['BOOKED', $now->copy()->subDays(12), 'PSA Tuas Mega Port, Singapore', 1.2644, 103.8220, 'Booked on DHL Express Sea-Air.', false, $operator1->id],
            ['PICKED_UP', $now->copy()->subDays(11)->subHours(2), 'Seletar Aerospace Park, Singapore', 1.4169, 103.8679, 'Picked up from facility.', false, $operator1->id],
            ['CUSTOMS_HOLD', $now->copy()->subDays(5), 'London Gateway Pre-Clearance Desk, UK', 51.5050, 0.4530, 'Pre-arrival customs hold for export license check.', true, $operator2->id],
            ['EXCEPTION_RESOLVED', $now->copy()->subDays(4), 'London Gateway Pre-Clearance Desk, UK', 51.5050, 0.4530, 'Export license verified; customs hold cleared ahead of vessel berthing.', false, $operator2->id],
            ['IN_TRANSIT', $now->copy()->subDays(2), 'Bay of Biscay Maritime Lane', 45.5000, -4.5000, 'Proceeding on schedule toward London Gateway.', false, $operator2->id],
        ]);

        ShipmentException::create([
            'shipment_id' => $s6->id,
            'exception_type' => ShipmentException::TYPE_CUSTOMS_HOLD,
            'severity' => 'LOW',
            'status' => ShipmentException::STATUS_RESOLVED,
            'location_name' => 'London Gateway Pre-Clearance Desk, UK',
            'latitude' => 51.5050,
            'longitude' => 0.4530,
            'detected_at' => $now->copy()->subDays(5),
            'resolved_at' => $now->copy()->subDays(4),
            'reason' => 'UK HMRC pre-arrival dual-use material declaration review.',
            'resolution_notes' => 'End-user certificate uploaded and approved; pre-clearance granted.',
            'reported_by' => $operator2->id,
            'resolved_by' => $operator2->id,
        ]);

        // 5.7 Ho Chi Minh City -> Hamburg (DELIVERED On-Time + VND & USD)
        $s7 = Shipment::create([
            'shipment_number' => 'NXT-202611-0007',
            'customer_id' => $customer3->id,
            'operator_id' => $operator1->id,
            'carrier_id' => $cma->id,
            'origin_location_id' => $hcmc->id,
            'destination_location_id' => $hamburg->id,
            'cargo_type' => 'Footwear & Consumer Goods',
            'cargo_description' => 'Export cartons of athletic footwear destined for German retail.',
            'weight' => 5200.00,
            'volume' => 31.00,
            'cargo_value' => 320000000,
            'cargo_currency' => 'VND',
            'shipping_cost' => 620.00,
            'shipping_currency' => 'USD',
            'expected_departure' => $now->copy()->subDays(45),
            'expected_arrival' => $now->copy()->subDays(25),
            'estimated_arrival' => $now->copy()->subDays(25)->subHours(2),
            'actual_departure' => $now->copy()->subDays(45),
            'actual_arrival' => $now->copy()->subDays(25)->subHours(2),
            'current_status' => Shipment::STATUS_DELIVERED,
            'is_delayed' => false,
            'delay_hours' => 0,
        ]);

        $this->addItems($s7, [
            ['Running Footwear Cartons', 'VN-FW-400', '6404.11', 500, 10.40, 320000000, 'VND'],
        ]);

        $this->addEvents($s7, [
            ['CREATED', $now->copy()->subDays(47), 'Ho Chi Minh City, Vietnam', 10.7626, 106.7917, 'Shipment registered.', false, $operator1->id],
            ['BOOKED', $now->copy()->subDays(46), 'Cat Lai Maritime Terminal, HCMC', 10.7626, 106.7917, 'Booked on CMA CGM.', false, $operator1->id],
            ['PICKED_UP', $now->copy()->subDays(45), 'Cat Lai Maritime Terminal, HCMC', 10.7626, 106.7917, 'Picked up.', false, $operator1->id],
            ['IN_TRANSIT', $now->copy()->subDays(44), 'PSA Tuas Mega Port, Singapore', 1.2644, 103.8220, 'Transshipped to Europe mainline.', false, $operator1->id],
            ['DELIVERED', $now->copy()->subDays(25)->subHours(2), 'Port of Hamburg Container Terminal, Germany', 53.5461, 9.9661, 'Delivered on time in Hamburg.', false, $operator2->id],
        ]);

        // 5.8 Kuala Lumpur -> Rotterdam (PICKED_UP + INVESTIGATING WEATHER_DELAY)
        $s8 = Shipment::create([
            'shipment_number' => 'NXT-202611-0008',
            'customer_id' => $customer3->id,
            'operator_id' => $operator1->id,
            'carrier_id' => $kuehne->id,
            'origin_location_id' => $kl->id,
            'destination_location_id' => $rotterdam->id,
            'cargo_type' => 'Medical Gloves & PPE',
            'cargo_description' => 'Nitrile examination gloves packed in 40ft container.',
            'weight' => 6400.00,
            'volume' => 38.00,
            'cargo_value' => 45000.00,
            'cargo_currency' => 'MYR',
            'shipping_cost' => 375.00,
            'shipping_currency' => 'EUR',
            'expected_departure' => $now->copy()->addHours(12),
            'expected_arrival' => $now->copy()->addDays(18),
            'estimated_arrival' => $now->copy()->addDays(18)->addHours(5),
            'actual_departure' => null,
            'actual_arrival' => null,
            'current_status' => Shipment::STATUS_PICKED_UP,
            'is_delayed' => false,
            'delay_hours' => 5.00,
            'delay_severity' => 'LOW',
            'delay_reason' => 'Monsoon squall at Port Klang delayed crane loading by 5 hours.',
        ]);

        $this->addItems($s8, [
            ['Medical Nitrile Gloves Box', 'MY-GLV-100', '4015.12', 1600, 4.00, 45000.00, 'MYR'],
        ]);

        $this->addEvents($s8, [
            ['CREATED', $now->copy()->subDays(2), 'Kuala Lumpur, Malaysia', 3.1390, 101.6869, 'Shipment created.', false, $operator1->id],
            ['BOOKED', $now->copy()->subDay(), 'Port Klang Logistics Gateway, Malaysia', 3.1390, 101.6869, 'Vessel slot confirmed.', false, $operator1->id],
            ['PICKED_UP', $now->copy()->subHours(8), 'Port Klang Logistics Gateway, Malaysia', 3.1390, 101.6869, 'Cargo picked up and staged at export yard.', false, $operator1->id],
            ['WEATHER_DELAY', $now->copy()->subHours(3), 'Port Klang Quay 4, Malaysia', 3.0005, 101.3910, 'Heavy squall temporarily paused gantry operations (+5h ETA adjustment).', true, $operator1->id],
        ]);

        ShipmentException::create([
            'shipment_id' => $s8->id,
            'exception_type' => ShipmentException::TYPE_WEATHER_DELAY,
            'severity' => 'LOW',
            'status' => ShipmentException::STATUS_INVESTIGATING,
            'location_name' => 'Port Klang Quay 4, Malaysia',
            'latitude' => 3.0005,
            'longitude' => 101.3910,
            'detected_at' => $now->copy()->subHours(3),
            'reason' => 'Heavy tropical storm interrupted container crane loading.',
            'reported_by' => $operator1->id,
        ]);

        // 5.9 Jakarta -> Hamburg (BOOKED)
        $s9 = Shipment::create([
            'shipment_number' => 'NXT-202611-0009',
            'customer_id' => $customer1->id,
            'operator_id' => $operator1->id,
            'carrier_id' => $maersk->id,
            'origin_location_id' => $jakarta->id,
            'destination_location_id' => $hamburg->id,
            'cargo_type' => 'Automotive Spare Parts',
            'cargo_description' => 'OEM brake calipers and aluminum alloy wheel hubs.',
            'weight' => 7100.00,
            'volume' => 26.50,
            'cargo_value' => 115000000,
            'cargo_currency' => 'IDR',
            'shipping_cost' => 890.00,
            'shipping_currency' => 'EUR',
            'expected_departure' => $now->copy()->addDays(2),
            'expected_arrival' => $now->copy()->addDays(24),
            'estimated_arrival' => $now->copy()->addDays(24),
            'current_status' => Shipment::STATUS_BOOKED,
            'is_delayed' => false,
            'delay_hours' => 0,
        ]);

        $this->addItems($s9, [
            ['Alloy Wheel Hub Set', 'AWH-ID-77', '8708.70', 300, 23.60, 115000000, 'IDR'],
        ]);

        $this->addEvents($s9, [
            ['CREATED', $now->copy()->subDays(1), 'Jakarta, Indonesia', -6.1025, 106.8806, 'Shipment order created.', false, $operator1->id],
            ['BOOKED', $now->copy()->subHours(10), 'Tanjung Priok International Port, Jakarta', -6.1025, 106.8806, 'Space booked on Maersk AE7 Service.', false, $operator1->id],
        ]);

        // 5.10 Bangkok -> Paris (CREATED)
        $s10 = Shipment::create([
            'shipment_number' => 'NXT-202611-0010',
            'customer_id' => $customer2->id,
            'operator_id' => $operator1->id,
            'carrier_id' => $dhl->id,
            'origin_location_id' => $bangkok->id,
            'destination_location_id' => $paris->id,
            'cargo_type' => 'Consumer Electronics',
            'cargo_description' => 'Smart home IoT gateways and power adapters.',
            'weight' => 890.00,
            'volume' => 5.20,
            'cargo_value' => 210000.00,
            'cargo_currency' => 'THB',
            'shipping_cost' => 340.00,
            'shipping_currency' => 'USD',
            'expected_departure' => $now->copy()->addDays(4),
            'expected_arrival' => $now->copy()->addDays(19),
            'estimated_arrival' => $now->copy()->addDays(19),
            'current_status' => Shipment::STATUS_CREATED,
            'is_delayed' => false,
            'delay_hours' => 0,
        ]);

        $this->addItems($s10, [
            ['IoT Edge Gateway Pro', 'IOT-TH-22', '8517.62', 450, 1.98, 210000.00, 'THB'],
        ]);

        $this->addEvents($s10, [
            ['CREATED', $now->copy()->subHours(4), 'Bangkok, Thailand', 13.7563, 100.5018, 'Awaiting carrier booking confirmation.', false, $operator1->id],
        ]);

        // 5.11 Historical Delivered On-Time Shipments for Monthly KPI & Trends
        $s11 = Shipment::create([
            'shipment_number' => 'NXT-202609-0011',
            'customer_id' => $customer1->id,
            'operator_id' => $operator1->id,
            'carrier_id' => $cma->id,
            'origin_location_id' => $jakarta->id,
            'destination_location_id' => $rotterdam->id,
            'cargo_type' => 'Furniture & Woodcraft',
            'cargo_description' => 'Certified teak outdoor furniture modules.',
            'weight' => 9200.00,
            'volume' => 42.00,
            'cargo_value' => 95000000,
            'cargo_currency' => 'IDR',
            'shipping_cost' => 760.00,
            'shipping_currency' => 'EUR',
            'expected_departure' => $now->copy()->subDays(78),
            'expected_arrival' => $now->copy()->subDays(58),
            'estimated_arrival' => $now->copy()->subDays(58)->subHours(6),
            'actual_departure' => $now->copy()->subDays(78),
            'actual_arrival' => $now->copy()->subDays(58)->subHours(6),
            'current_status' => Shipment::STATUS_DELIVERED,
            'is_delayed' => false,
            'delay_hours' => 0,
        ]);
        $this->addEvents($s11, [
            ['CREATED', $now->copy()->subDays(80), 'Jakarta, Indonesia', -6.1025, 106.8806, 'Order registered.', false, $operator1->id],
            ['IN_TRANSIT', $now->copy()->subDays(77), 'PSA Tuas Mega Port, Singapore', 1.2644, 103.8220, 'Departed SEA hub.', false, $operator1->id],
            ['DELIVERED', $now->copy()->subDays(58)->subHours(6), 'Port of Rotterdam Europort, Netherlands', 51.9244, 4.4777, 'Delivered on time.', false, $operator2->id],
        ]);

        $s12 = Shipment::create([
            'shipment_number' => 'NXT-202610-0012',
            'customer_id' => $customer2->id,
            'operator_id' => $operator2->id,
            'carrier_id' => $kuehne->id,
            'origin_location_id' => $singapore->id,
            'destination_location_id' => $amsterdam->id,
            'cargo_type' => 'Pharmaceutical Cold-Chain',
            'cargo_description' => 'Temperature-monitored reagents.',
            'weight' => 1120.00,
            'volume' => 6.80,
            'cargo_value' => 14800.00,
            'cargo_currency' => 'SGD',
            'shipping_cost' => 450.00,
            'shipping_currency' => 'EUR',
            'expected_departure' => $now->copy()->subDays(52),
            'expected_arrival' => $now->copy()->subDays(34),
            'estimated_arrival' => $now->copy()->subDays(34),
            'actual_departure' => $now->copy()->subDays(52),
            'actual_arrival' => $now->copy()->subDays(34),
            'current_status' => Shipment::STATUS_DELIVERED,
            'is_delayed' => false,
            'delay_hours' => 0,
        ]);
        $this->addEvents($s12, [
            ['CREATED', $now->copy()->subDays(54), 'Singapore, Singapore', 1.2644, 103.8220, 'Order registered.', false, $operator1->id],
            ['IN_TRANSIT', $now->copy()->subDays(51), 'Suez Canal Transit Hub, Egypt', 31.2653, 32.3019, 'In transit to Europe.', false, $operator2->id],
            ['DELIVERED', $now->copy()->subDays(34), 'Amsterdam Westpoort Logistics Center, Netherlands', 52.3676, 4.9041, 'Delivered exactly on schedule.', false, $operator2->id],
        ]);

        // 5.13 Demo Customer (customer@nextrack.test) Shipments for UAS Live Portal Demo
        $demoCustomer = User::where('email', 'customer@nextrack.test')->first() ?? $customer1;

        $s13 = Shipment::create([
            'shipment_number' => 'NXT-202611-0013',
            'customer_id' => $demoCustomer->id,
            'operator_id' => $operator1->id,
            'carrier_id' => $maersk->id,
            'origin_location_id' => $jakarta->id,
            'destination_location_id' => $rotterdam->id,
            'cargo_type' => 'Medical & Lab Instruments',
            'cargo_description' => 'Precision diagnostic equipment bound for Rotterdam distribution center.',
            'weight' => 1850.00,
            'volume' => 11.20,
            'cargo_value' => 38000000,
            'cargo_currency' => 'IDR',
            'shipping_cost' => 310.00,
            'shipping_currency' => 'EUR',
            'expected_departure' => $now->copy()->subDays(9),
            'expected_arrival' => $now->copy()->addHours(14),
            'estimated_arrival' => $now->copy()->addHours(29),
            'actual_departure' => $now->copy()->subDays(9),
            'current_status' => Shipment::STATUS_IN_TRANSIT,
            'is_delayed' => true,
            'delay_hours' => 15.00,
            'delay_severity' => 'MEDIUM',
            'delay_reason' => 'Customs clearance hold at Rotterdam Europort inspection bay (+15h delay, >= 12h Group A threshold).',
        ]);

        $this->addItems($s13, [
            ['Diagnostic Centrifuge Unit', 'DCU-ID-202', '8421.19', 12, 110.00, 38000000, 'IDR'],
        ]);

        $this->addEvents($s13, [
            ['CREATED', $now->copy()->subDays(11), 'Jakarta, Indonesia', -6.1025, 106.8806, 'Shipment order registered.', false, $operator1->id],
            ['BOOKED', $now->copy()->subDays(10), 'Tanjung Priok International Port, Jakarta', -6.1025, 106.8806, 'Container booked on Maersk AE Service.', false, $operator1->id],
            ['PICKED_UP', $now->copy()->subDays(9)->subHours(3), 'Jakarta Export Hub, Indonesia', -6.1025, 106.8806, 'Picked up and sealed.', false, $operator1->id],
            ['IN_TRANSIT', $now->copy()->subDays(5), 'Suez Canal Transit Hub, Egypt', 31.2653, 32.3019, 'Transited Suez Canal northbound.', false, $operator2->id],
            ['CUSTOMS_HOLD', $now->copy()->subHours(10), 'Port of Rotterdam Customs Gate, Netherlands', 51.9244, 4.4777, 'Held for customs invoice verification (CUSTOMS_HOLD).', true, $operator2->id],
        ]);

        ShipmentException::create([
            'shipment_id' => $s13->id,
            'exception_type' => ShipmentException::TYPE_CUSTOMS_HOLD,
            'severity' => 'MEDIUM',
            'status' => ShipmentException::STATUS_INVESTIGATING,
            'location_name' => 'Port of Rotterdam Customs Gate, Netherlands',
            'latitude' => 51.9244,
            'longitude' => 4.4777,
            'detected_at' => $now->copy()->subHours(10),
            'reason' => 'Dutch Customs verifying medical calibration certificate.',
            'reported_by' => $operator2->id,
        ]);

        $s14 = Shipment::create([
            'shipment_number' => 'NXT-202611-0014',
            'customer_id' => $demoCustomer->id,
            'operator_id' => $operator2->id,
            'carrier_id' => $dhl->id,
            'origin_location_id' => $singapore->id,
            'destination_location_id' => $amsterdam->id,
            'cargo_type' => 'Industrial Sensors',
            'cargo_description' => 'Automated warehouse telemetry sensors delivered on schedule.',
            'weight' => 640.00,
            'volume' => 4.10,
            'cargo_value' => 9200.00,
            'cargo_currency' => 'SGD',
            'shipping_cost' => 290.00,
            'shipping_currency' => 'EUR',
            'expected_departure' => $now->copy()->subDays(20),
            'expected_arrival' => $now->copy()->subDays(4),
            'estimated_arrival' => $now->copy()->subDays(4)->subHours(3),
            'actual_departure' => $now->copy()->subDays(20),
            'actual_arrival' => $now->copy()->subDays(4)->subHours(3),
            'current_status' => Shipment::STATUS_DELIVERED,
            'is_delayed' => false,
            'delay_hours' => 0,
        ]);

        $this->addEvents($s14, [
            ['CREATED', $now->copy()->subDays(22), 'Singapore, Singapore', 1.2644, 103.8220, 'Shipment order created.', false, $operator1->id],
            ['IN_TRANSIT', $now->copy()->subDays(19), 'PSA Tuas Mega Port, Singapore', 1.2644, 103.8220, 'Departed Singapore.', false, $operator1->id],
            ['DELIVERED', $now->copy()->subDays(4)->subHours(3), 'Amsterdam Westpoort Logistics Center, Netherlands', 52.3676, 4.9041, 'Delivered 3 hours ahead of expected arrival.', false, $operator2->id],
        ]);

        Notification::create([
            'user_id' => $demoCustomer->id,
            'shipment_id' => $s13->id,
            'type' => 'CUSTOMS_HOLD',
            'title' => 'Customs Hold Active: NXT-202611-0013',
            'message' => 'Your Jakarta -> Rotterdam shipment is under CUSTOMS_HOLD at Rotterdam (+15h delay).',
        ]);

        // 6. Notifications
        Notification::create([
            'user_id' => $customer1->id,
            'shipment_id' => $s1->id,
            'type' => 'CUSTOMS_HOLD',
            'title' => 'Customs Hold Detected: NXT-202611-0001',
            'message' => 'Your Jakarta -> Rotterdam shipment is under CUSTOMS_HOLD at Port of Rotterdam. Expected delay: 16 hours.',
        ]);

        Notification::create([
            'user_id' => $operator2->id,
            'shipment_id' => $s1->id,
            'type' => 'DELAY_DETECTED',
            'title' => 'Group A Delay Threshold Exceeded (16h >= 12h)',
            'message' => 'Shipment NXT-202611-0001 has exceeded the 12-hour Group A threshold due to CUSTOMS_HOLD.',
        ]);

        Notification::create([
            'user_id' => $customer2->id,
            'shipment_id' => $s6->id,
            'type' => 'EXCEPTION_RESOLVED',
            'title' => 'Customs Hold Resolved: NXT-202611-0006',
            'message' => 'Pre-clearance customs hold at London Gateway has been resolved. Shipment is back on schedule.',
            'read_at' => $now->copy()->subDays(3),
        ]);

        Notification::create([
            'user_id' => $customer1->id,
            'shipment_id' => $s9->id,
            'type' => 'STATUS_UPDATED',
            'title' => 'Shipment Booked: NXT-202611-0009',
            'message' => 'Shipment NXT-202611-0009 (Jakarta -> Hamburg) is now BOOKED with Maersk Line.',
        ]);

        // 7. Audit Logs
        AuditLog::create([
            'user_id' => $admin->id,
            'action' => 'SYSTEM_CONFIG_INITIALIZED',
            'entity_type' => 'SystemSetting',
            'entity_id' => 1,
            'description' => 'Initialized Group A configuration: SEA -> Europe corridor, 12h delay threshold, CUSTOMS_HOLD primary exception.',
            'metadata' => ['group' => 'A', 'delay_threshold_hours' => 12],
            'ip_address' => '127.0.0.1',
        ]);

        AuditLog::create([
            'user_id' => $operator2->id,
            'action' => 'EXCEPTION_REPORTED',
            'entity_type' => 'ShipmentException',
            'entity_id' => 1,
            'description' => 'Logged CUSTOMS_HOLD exception on shipment NXT-202611-0001 at Rotterdam.',
            'metadata' => ['shipment_number' => 'NXT-202611-0001', 'exception_type' => 'CUSTOMS_HOLD'],
            'ip_address' => '127.0.0.1',
        ]);

        AuditLog::create([
            'user_id' => $operator2->id,
            'action' => 'EXCEPTION_RESOLVED',
            'entity_type' => 'ShipmentException',
            'entity_id' => 3,
            'description' => 'Resolved CUSTOMS_HOLD on shipment NXT-202611-0006 at London Gateway.',
            'metadata' => ['shipment_number' => 'NXT-202611-0006'],
            'ip_address' => '127.0.0.1',
        ]);
    }

    private function addItems(Shipment $shipment, array $items): void
    {
        foreach ($items as [$name, $sku, $hs, $qty, $weight, $value, $currency]) {
            ShipmentItem::create([
                'shipment_id' => $shipment->id,
                'item_name' => $name,
                'sku' => $sku,
                'hs_code' => $hs,
                'quantity' => $qty,
                'unit_weight' => $weight,
                'declared_value' => $value,
                'currency_code' => $currency,
            ]);
        }
    }

    private function addEvents(Shipment $shipment, array $events): void
    {
        foreach ($events as [$type, $time, $location, $lat, $lng, $desc, $isException, $userId]) {
            TrackingEvent::create([
                'shipment_id' => $shipment->id,
                'event_type' => $type,
                'event_time' => $time,
                'location_name' => $location,
                'latitude' => $lat,
                'longitude' => $lng,
                'description' => $desc,
                'is_exception' => $isException,
                'created_by' => $userId,
            ]);
        }
    }
}
