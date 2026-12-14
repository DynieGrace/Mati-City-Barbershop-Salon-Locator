<?php
declare(strict_types=1);

/**
 * Populate the database with realistic demo content for Mati City.
 * All accounts use clearly documented demo passwords (see README).
 */
function seed_database(PDO $pdo): void
{
    $pdo->beginTransaction();

    try {
        // -----------------------------------------------------------------
        // Users
        // -----------------------------------------------------------------
        $users = [
            ['Mati City Administrator', 'admin@matilocator.test',     'Admin@123',    'admin',    '0917 000 0001', 'active', 120],
            ['Marco Reyes',             'owner@matilocator.test',     'Owner@123',    'owner',    '0917 111 2222', 'active', 95],
            ['Liza Fernandez',          'liza@matilocator.test',      'Owner@123',    'owner',    '0918 222 3333', 'active', 82],
            ['Jomar Diaz',              'jomar@matilocator.test',     'Owner@123',    'owner',    '0999 333 4444', 'active', 70],
            ['Andrea Villanueva',       'andrea@matilocator.test',    'Owner@123',    'owner',    '0917 444 5555', 'active', 68],
            ['Rico Mendoza',            'rico@matilocator.test',      'Owner@123',    'owner',    '0918 555 6666', 'active', 55],
            ['Grace Lim',               'grace@matilocator.test',     'Owner@123',    'owner',    '0999 666 7777', 'active', 42],
            ['Carlo Santos',            'pending@matilocator.test',   'Owner@123',    'owner',    '0906 444 5555', 'active', 4],
            ['Ana Villanueva',          'customer@matilocator.test',  'Customer@123', 'customer', '0927 555 6666', 'active', 75],
            ['Brian Mercado',           'brian@example.com',          'Customer@123', 'customer', '0917 666 7777', 'active', 64],
            ['Chloe Ramirez',           'chloe@example.com',          'Customer@123', 'customer', '0918 777 8888', 'active', 58],
            ['Dennis Lim',              'dennis@example.com',         'Customer@123', 'customer', '0999 888 9999', 'active', 47],
            ['Erika Gomez',             'erika@example.com',          'Customer@123', 'customer', '0906 999 1111', 'active', 39],
            ['Paolo Navarro',           'paolo@example.com',          'Customer@123', 'customer', '0927 121 2121', 'active', 31],
            ['Sofia Cruz',              'sofia@example.com',          'Customer@123', 'customer', '0917 313 1415', 'active', 22],
        ];

        $userStmt = $pdo->prepare(
            'INSERT INTO users (name, email, password_hash, role, phone, status, created_at)
             VALUES (:name, :email, :hash, :role, :phone, :status, :created)'
        );

        $userIds = [];
        foreach ($users as $u) {
            $created = gmdate('Y-m-d H:i:s', time() - ($u[6] * 86400));
            $userStmt->execute([
                ':name'    => $u[0],
                ':email'   => $u[1],
                ':hash'    => password_hash($u[2], PASSWORD_DEFAULT),
                ':role'    => $u[3],
                ':phone'   => $u[4],
                ':status'  => $u[5],
                ':created' => $created,
            ]);
            $userIds[$u[1]] = (int) $pdo->lastInsertId();
        }

        $adminId = $userIds['admin@matilocator.test'];

        // -----------------------------------------------------------------
        // Categories
        // -----------------------------------------------------------------
        $categories = [
            ['Barbershop',   'barbershop', 'barbershop', 'scissors', 'Classic cuts, fades and shaves for men and boys.'],
            ['Hair Salon',   'hair-salon', 'salon',      'sparkles', 'Cuts, colouring, rebonding and styling for every hair type.'],
            ['Beauty Salon', 'beauty-salon', 'salon',    'flower',   'Makeup, facials, waxing and full beauty services.'],
            ['Unisex Salon', 'unisex-salon', 'both',     'brush',    'Modern hair and styling services for the whole family.'],
        ];

        $catStmt = $pdo->prepare(
            'INSERT INTO shop_categories (name, slug, kind, icon, description, created_at)
             VALUES (:name, :slug, :kind, :icon, :description, :created)'
        );
        $categoryIds = [];
        foreach ($categories as $c) {
            $catStmt->execute([
                ':name'        => $c[0],
                ':slug'        => $c[1],
                ':kind'        => $c[2],
                ':icon'        => $c[3],
                ':description' => $c[4],
                ':created'     => gmdate('Y-m-d H:i:s', time() - (150 * 86400)),
            ]);
            $categoryIds[$c[0]] = (int) $pdo->lastInsertId();
        }

        // -----------------------------------------------------------------
        // Shop owners
        // -----------------------------------------------------------------
        $owners = [
            ['owner@matilocator.test', 'Marco Reyes',    '0917 111 2222', 'MATI-BP-2024-0193', 'approved', 88],
            ['liza@matilocator.test',  'Liza Fernandez', '0918 222 3333', 'MATI-BP-2023-0451', 'approved', 76],
            ['jomar@matilocator.test', 'Jomar Diaz',     '0999 333 4444', 'MATI-BP-2025-0087', 'approved', 51],
            ['andrea@matilocator.test', 'Andrea Villanueva', '0917 444 5555', 'MATI-BP-2024-0221', 'approved', 68],
            ['rico@matilocator.test',   'Rico Mendoza',  '0918 555 6666', 'MATI-BP-2023-0318', 'approved', 55],
            ['grace@matilocator.test',  'Grace Lim',     '0999 666 7777', 'MATI-BP-2025-0142', 'approved', 42],
            ['pending@matilocator.test', 'Carlo Santos', '0906 444 5555', 'MATI-BP-2026-0112', 'pending',  4],
        ];

        $ownerStmt = $pdo->prepare(
            'INSERT INTO shop_owners
                (user_id, owner_name, contact_number, business_permit, approval_status, reviewed_by, reviewed_at, created_at, updated_at)
             VALUES
                (:user_id, :owner_name, :contact, :permit, :status, :reviewed_by, :reviewed_at, :created, :updated)'
        );
        $ownerIds = [];
        foreach ($owners as $o) {
            $created = gmdate('Y-m-d H:i:s', time() - ($o[5] * 86400));
            $reviewedAt = $o[4] === 'approved' ? gmdate('Y-m-d H:i:s', time() - (($o[5] - 1) * 86400)) : null;
            $ownerStmt->execute([
                ':user_id'     => $userIds[$o[0]],
                ':owner_name'  => $o[1],
                ':contact'     => $o[2],
                ':permit'      => $o[3],
                ':status'      => $o[4],
                ':reviewed_by' => $o[4] === 'approved' ? $adminId : null,
                ':reviewed_at' => $reviewedAt,
                ':created'     => $created,
                ':updated'     => $reviewedAt,
            ]);
            $ownerIds[$o[0]] = (int) $pdo->lastInsertId();
        }

        // -----------------------------------------------------------------
        // Shops + locations
        // -----------------------------------------------------------------
        $weekdayHours = ['closed' => false, 'open' => '09:00', 'close' => '20:00'];
        $shortHours   = ['closed' => false, 'open' => '10:00', 'close' => '18:00'];
        $salonHours   = ['closed' => false, 'open' => '09:00', 'close' => '19:00'];
        $closed       = ['closed' => true, 'open' => '09:00', 'close' => '19:00'];

        $standardHours = static function (array $monSat, array $sun) : string {
            $hours = [];
            foreach (['monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday'] as $day) {
                $hours[$day] = $monSat;
            }
            $hours['sunday'] = $sun;
            return json_encode($hours);
        };

        $shops = [
            [
                'owner' => 'owner@matilocator.test', 'category' => 'Barbershop',
                'name' => 'Blade & Fade Barbershop', 'slug' => 'blade-and-fade-barbershop',
                'address' => 'Mabini Street, Poblacion, Mati City', 'barangay' => 'Central (Poblacion)',
                'contact' => '0917 111 2222', 'email' => 'hello@bladeandfade.ph',
                'description' => "Mati's home of clean fades and old-school shaves. Blade & Fade combines time-honoured barbering with a relaxed, air-conditioned lounge right in the heart of Poblacion. Our barbers are trained in classic scissor work, modern skin fades and hot-towel shaves, and every visit ends with a complimentary shoulder massage. Walk-ins are always welcome, though weekend afternoons fill up quickly.",
                'hours' => $standardHours($weekdayHours, $shortHours),
                'chairs' => 4, 'stations' => 0, 'capacity' => 14, 'price' => '₱₱',
                'status' => 'approved', 'featured' => 1, 'days' => 64,
                'lat' => 6.95380, 'lng' => 126.21560, 'landmark' => 'Across from Mati City Hall, beside the old Rizal monument.',
            ],
            [
                'owner' => 'owner@matilocator.test', 'category' => 'Barbershop',
                'name' => "The Gentleman's Chair", 'slug' => 'the-gentlemens-chair',
                'address' => 'Quezon Street, Matiao, Mati City', 'barangay' => 'Matiao',
                'contact' => '0999 333 4444', 'email' => 'book@gentlemanschair.ph',
                'description' => "A quiet, wood-panelled barbershop for men who take their look seriously. The Gentleman's Chair offers precision cuts, beard sculpting and traditional straight-razor shaves in a private, club-like setting. Ask for the signature charcoal facial if you have an extra thirty minutes — it is the best-kept secret on Quezon Street.",
                'hours' => $standardHours($weekdayHours, $closed),
                'chairs' => 3, 'stations' => 0, 'capacity' => 10, 'price' => '₱₱',
                'status' => 'approved', 'featured' => 0, 'days' => 52,
                'lat' => 6.94790, 'lng' => 126.23170, 'landmark' => 'Second floor of the yellow building near Matiao Barangay Hall.',
            ],
            [
                'owner' => 'liza@matilocator.test', 'category' => 'Beauty Salon',
                'name' => 'Glow Beauty Salon', 'slug' => 'glow-beauty-salon',
                'address' => 'Rizal Street, Poblacion, Mati City', 'barangay' => 'Central (Poblacion)',
                'contact' => '0918 222 3333', 'email' => 'studio@glowbeauty.ph',
                'description' => "Glow is a light-filled beauty studio built around one idea: you should leave feeling like the best version of yourself. From everyday blowouts and hair colour to bridal makeup and relaxing facials, our team uses salon-grade products and takes the time to understand what you actually want. We are proud to be one of Mati's most-reviewed salons.",
                'hours' => $standardHours($salonHours, $shortHours),
                'chairs' => 0, 'stations' => 6, 'capacity' => 16, 'price' => '₱₱',
                'status' => 'approved', 'featured' => 1, 'days' => 58,
                'lat' => 6.95610, 'lng' => 126.21990, 'landmark' => 'Above the Rizal Street coffee shop, a few doors from the public market.',
            ],
            [
                'owner' => 'liza@matilocator.test', 'category' => 'Unisex Salon',
                'name' => 'Studio 126 Hair & Beauty', 'slug' => 'studio-126-hair-and-beauty',
                'address' => 'Sainz Road, Mati City', 'barangay' => 'Sainz',
                'contact' => '0918 222 3333', 'email' => 'hello@studio126.ph',
                'description' => "Studio 126 is a modern unisex salon where everyone is welcome. Our stylists specialise in rebonding, digital perms and dimensional colour, while the barber corner handles sharp cuts and beard trims. We use ammonia-free colour lines and keep the space bright, cool and family-friendly.",
                'hours' => $standardHours($salonHours, $shortHours),
                'chairs' => 0, 'stations' => 5, 'capacity' => 14, 'price' => '₱₱',
                'status' => 'approved', 'featured' => 0, 'days' => 40,
                'lat' => 6.94050, 'lng' => 126.20920, 'landmark' => 'Ground floor of the Sainz commercial strip, beside the pharmacy.',
            ],
            [
                'owner' => 'jomar@matilocator.test', 'category' => 'Barbershop',
                'name' => 'Coastal Cuts Barbershop', 'slug' => 'coastal-cuts-barbershop',
                'address' => 'Dahican Beach Road, Dahican, Mati City', 'barangay' => 'Dahican',
                'contact' => '0999 333 4444', 'email' => 'coastalcuts@example.ph',
                'description' => "Surf, sand and a fresh fade. Coastal Cuts is the laid-back beachside barbershop in Dahican, popular with surfers, tourists and locals alike. Expect open-air chairs, reggae on the speakers and barbers who know how to work with sun-bleached hair. Rinse-off showers are available for customers coming straight from the water.",
                'hours' => $standardHours($shortHours, $shortHours),
                'chairs' => 3, 'stations' => 0, 'capacity' => 10, 'price' => '₱',
                'status' => 'approved', 'featured' => 1, 'days' => 35,
                'lat' => 6.92510, 'lng' => 126.24830, 'landmark' => 'Beachfront strip, 50 metres from the Dahican surfing area.',
            ],
            [
                'owner' => 'jomar@matilocator.test', 'category' => 'Barbershop',
                'name' => 'Sharp Cuts Barbershop', 'slug' => 'sharp-cuts-barbershop',
                'address' => 'Bonifacio Street, Poblacion, Mati City', 'barangay' => 'Central (Poblacion)',
                'contact' => '0999 333 4444', 'email' => 'sharpcuts@example.ph',
                'description' => "Fast, friendly and affordable. Sharp Cuts has been cutting hair in downtown Mati for years and is the go-to spot for students, workers and families who want a clean cut without the wait. Five chairs, no fuss, and a loyal group of barbers who remember your preferred guard number.",
                'hours' => $standardHours($weekdayHours, $shortHours),
                'chairs' => 5, 'stations' => 0, 'capacity' => 18, 'price' => '₱',
                'status' => 'approved', 'featured' => 0, 'days' => 21,
                'lat' => 6.95690, 'lng' => 126.21130, 'landmark' => 'Corner of Bonifacio and Mabini Streets, opposite the bus terminal.',
            ],
            [
                'owner' => 'liza@matilocator.test', 'category' => 'Hair Salon',
                'name' => 'Lush Locks Hair Studio', 'slug' => 'lush-locks-hair-studio',
                'address' => 'Badas National Road, Badas, Mati City', 'barangay' => 'Badas',
                'contact' => '0918 222 3333', 'email' => 'hello@lushlocks.ph',
                'description' => "Lush Locks is a boutique hair studio in Badas focused on healthy hair and low-maintenance colour. We are known for lived-in balayage, keratin smoothing and curly-hair cuts. Every appointment starts with a proper consultation, and our stylists will happily show you how to recreate the look at home.",
                'hours' => $standardHours($salonHours, $closed),
                'chairs' => 0, 'stations' => 4, 'capacity' => 10, 'price' => '₱₱₱',
                'status' => 'approved', 'featured' => 0, 'days' => 14,
                'lat' => 6.96920, 'lng' => 126.20180, 'landmark' => 'Along the Badas national road, beside the covered court.',
            ],
            [
                'owner' => 'pending@matilocator.test', 'category' => 'Barbershop',
                'name' => 'Fade Factory', 'slug' => 'fade-factory',
                'address' => 'Lopez Jaena Street, Poblacion, Mati City', 'barangay' => 'Central (Poblacion)',
                'contact' => '0906 444 5555', 'email' => 'fadefactory@example.ph',
                'description' => "A new-generation barbershop bringing modern fades, line-ups and creative colour to Mati City. Fade Factory is currently completing its fit-out and is awaiting city permits before opening to the public.",
                'hours' => $standardHours($weekdayHours, $closed),
                'chairs' => 3, 'stations' => 0, 'capacity' => 9, 'price' => '₱',
                'status' => 'pending', 'featured' => 0, 'days' => 5,
                'lat' => 6.94990, 'lng' => 126.21770, 'landmark' => 'Former hardware store on Lopez Jaena Street, near the public market.',
            ],
            [
                'owner' => 'pending@matilocator.test', 'category' => 'Beauty Salon',
                'name' => 'The Crown Room', 'slug' => 'the-crown-room',
                'address' => 'Dahican Road, Mati City', 'barangay' => 'Dahican',
                'contact' => '0906 444 5555', 'email' => 'crownroom@example.ph',
                'description' => "A planned bridal and events beauty studio in Dahican. The application is on hold while the owner completes the required business documentation.",
                'hours' => $standardHours($salonHours, $closed),
                'chairs' => 0, 'stations' => 4, 'capacity' => 8, 'price' => '₱₱₱',
                'status' => 'rejected', 'featured' => 0, 'days' => 9,
                'lat' => 6.93050, 'lng' => 126.24010, 'landmark' => 'Dahican Road, near the barangay gym.',
            ],
            [
                'owner' => 'owner@matilocator.test', 'category' => 'Barbershop',
                'name' => 'Fade District Barbershop', 'slug' => 'fade-district-barbershop',
                'address' => 'Mabini Street, Poblacion, Mati City', 'barangay' => 'Central (Poblacion)',
                'contact' => '0917 123 4567', 'email' => 'hello@fadedistrict.ph',
                'description' => "A modern barbershop in the heart of Poblacion with four chairs and a steady playlist. Fade District is known for clean skin fades, sharp line-ups and friendly, no-rush service. Walk-ins are welcome, and students get a discount on weekday afternoons.",
                'hours' => $standardHours($weekdayHours, $shortHours),
                'chairs' => 4, 'stations' => 0, 'capacity' => 12, 'price' => '₱₱',
                'status' => 'approved', 'featured' => 1, 'days' => 48,
                'lat' => 6.95120, 'lng' => 126.21480, 'landmark' => 'Mabini Street, a few doors from the public market.',
            ],
            [
                'owner' => 'grace@matilocator.test', 'category' => 'Barbershop',
                'name' => 'The Sharp Society', 'slug' => 'the-sharp-society',
                'address' => 'Rizal Street, Poblacion, Mati City', 'barangay' => 'Central (Poblacion)',
                'contact' => '0999 234 5678', 'email' => 'hello@sharpsociety.ph',
                'description' => "An upscale barber lounge on Rizal Street for men who want a precise, consultation-led cut. The team specialises in executive fades, beard sculpting and traditional straight-razor shaves. Complimentary coffee and a quiet waiting lounge come with every visit.",
                'hours' => $standardHours($weekdayHours, $closed),
                'chairs' => 3, 'stations' => 0, 'capacity' => 9, 'price' => '₱₱₱',
                'status' => 'approved', 'featured' => 0, 'days' => 44,
                'lat' => 6.95840, 'lng' => 126.21890, 'landmark' => 'Rizal Street, above the bookstore near City Hall.',
            ],
            [
                'owner' => 'jomar@matilocator.test', 'category' => 'Barbershop',
                'name' => 'Dahican Surf Cuts', 'slug' => 'dahican-surf-cuts',
                'address' => 'Dahican Beach Road, Dahican, Mati City', 'barangay' => 'Dahican',
                'contact' => '0999 345 6789', 'email' => 'surf@dahicancuts.ph',
                'description' => "A beachside barbershop built for the Dahican crowd. Surfers and visitors can walk in straight from the water for a quick cut, fade or beard tidy-up. The open-air waiting area and salt-air vibe make it a favourite weekend stop.",
                'hours' => $standardHours($shortHours, $shortHours),
                'chairs' => 3, 'stations' => 0, 'capacity' => 10, 'price' => '₱',
                'status' => 'approved', 'featured' => 0, 'days' => 37,
                'lat' => 6.92280, 'lng' => 126.25120, 'landmark' => 'Beachfront, beside the surfboard rental stalls.',
            ],
            [
                'owner' => 'owner@matilocator.test', 'category' => 'Barbershop',
                'name' => 'Kingsmen Barber Lounge', 'slug' => 'kingsmen-barber-lounge',
                'address' => 'Bonifacio Street, Poblacion, Mati City', 'barangay' => 'Central (Poblacion)',
                'contact' => '0917 456 7890', 'email' => 'kingsmen@example.ph',
                'description' => "Kingsmen brings a classic barber-lounge feel to Bonifacio Street. Five chairs, hot-towel shaves and a big-screen sports corner keep the atmosphere relaxed. The barbers are especially good with textured hair and stubborn cowlicks.",
                'hours' => $standardHours($weekdayHours, $shortHours),
                'chairs' => 5, 'stations' => 0, 'capacity' => 16, 'price' => '₱₱',
                'status' => 'approved', 'featured' => 0, 'days' => 33,
                'lat' => 6.95620, 'lng' => 126.20690, 'landmark' => 'Bonifacio Street, near the old plaza.',
            ],
            [
                'owner' => 'liza@matilocator.test', 'category' => 'Beauty Salon',
                'name' => 'Bloom & Blush Beauty Bar', 'slug' => 'bloom-and-blush-beauty-bar',
                'address' => 'Rizal Street, Poblacion, Mati City', 'barangay' => 'Central (Poblacion)',
                'contact' => '0918 567 8901', 'email' => 'hello@bloomandblush.ph',
                'description' => "A bright beauty bar on Rizal Street offering hair, makeup and nail services under one roof. Bloom & Blush is popular for soft glam makeup, everyday blowouts and pampering facials. The team uses salon-grade products and keeps the space cool and welcoming.",
                'hours' => $standardHours($salonHours, $shortHours),
                'chairs' => 0, 'stations' => 5, 'capacity' => 14, 'price' => '₱₱',
                'status' => 'approved', 'featured' => 0, 'days' => 31,
                'lat' => 6.95490, 'lng' => 126.22070, 'landmark' => 'Rizal Street, beside the flower shop.',
            ],
            [
                'owner' => 'andrea@matilocator.test', 'category' => 'Hair Salon',
                'name' => 'Hair Theory Studio', 'slug' => 'hair-theory-studio',
                'address' => 'Sainz Road, Sainz, Mati City', 'barangay' => 'Sainz',
                'contact' => '0917 678 9012', 'email' => 'hello@hairtheory.ph',
                'description' => "A boutique hair studio in Sainz focused on healthy hair and lived-in colour. Hair Theory is known for balayage, keratin smoothing and honest consultations. Every service starts with a proper hair and scalp assessment.",
                'hours' => $standardHours($salonHours, $closed),
                'chairs' => 0, 'stations' => 4, 'capacity' => 12, 'price' => '₱₱',
                'status' => 'approved', 'featured' => 0, 'days' => 29,
                'lat' => 6.93780, 'lng' => 126.20760, 'landmark' => 'Sainz Road, across from the elementary school.',
            ],
            [
                'owner' => 'liza@matilocator.test', 'category' => 'Beauty Salon',
                'name' => 'The Glam Room', 'slug' => 'the-glam-room',
                'address' => 'Quezon Street, Matiao, Mati City', 'barangay' => 'Matiao',
                'contact' => '0918 789 0123', 'email' => 'glam@theglamroom.ph',
                'description' => "An events-focused beauty salon near Matiao Barangay Hall. The Glam Room handles bridal hair and makeup, special-occasion styling and facial treatments. Trials are available for brides and debutantes.",
                'hours' => $standardHours($salonHours, $shortHours),
                'chairs' => 0, 'stations' => 4, 'capacity' => 10, 'price' => '₱₱₱',
                'status' => 'approved', 'featured' => 0, 'days' => 27,
                'lat' => 6.94680, 'lng' => 126.22940, 'landmark' => 'Quezon Street, near Matiao Barangay Hall.',
            ],
            [
                'owner' => 'rico@matilocator.test', 'category' => 'Unisex Salon',
                'name' => 'Coastal Glow Salon', 'slug' => 'coastal-glow-salon',
                'address' => 'Dahican Road, Dahican, Mati City', 'barangay' => 'Dahican',
                'contact' => '0999 890 1234', 'email' => 'hello@coastalglow.ph',
                'description' => "A unisex salon along Dahican Road with a relaxed, beach-town feel. Coastal Glow offers cuts, colour, rebonding and foot spa services for the whole family. Walk-ins are welcome, but weekends fill up fast.",
                'hours' => $standardHours($salonHours, $shortHours),
                'chairs' => 0, 'stations' => 5, 'capacity' => 15, 'price' => '₱₱',
                'status' => 'approved', 'featured' => 0, 'days' => 25,
                'lat' => 6.92760, 'lng' => 126.24580, 'landmark' => 'Dahican Road, beside the beach resort entrance.',
            ],
            [
                'owner' => 'andrea@matilocator.test', 'category' => 'Hair Salon',
                'name' => 'Badas Hair Lounge', 'slug' => 'badas-hair-lounge',
                'address' => 'Badas National Road, Badas, Mati City', 'barangay' => 'Badas',
                'contact' => '0917 901 2345', 'email' => 'hello@badashair.ph',
                'description' => "A friendly neighbourhood hair lounge on the Badas national road. The stylists specialise in cuts, blowouts and colour refreshes, with a strong focus on hair health. Parking is available beside the shop.",
                'hours' => $standardHours($salonHours, $closed),
                'chairs' => 0, 'stations' => 4, 'capacity' => 11, 'price' => '₱₱',
                'status' => 'approved', 'featured' => 0, 'days' => 23,
                'lat' => 6.97150, 'lng' => 126.20450, 'landmark' => 'Badas National Road, near the covered court.',
            ],
            [
                'owner' => 'rico@matilocator.test', 'category' => 'Unisex Salon',
                'name' => 'Mayo Cuts & Styles', 'slug' => 'mayo-cuts-and-styles',
                'address' => 'Mayo Road, Mayo, Mati City', 'barangay' => 'Mayo',
                'contact' => '0999 012 3456', 'email' => 'mayo@cutsandstyles.ph',
                'description' => "A community unisex salon in Mayo serving students, workers and families. Mayo Cuts & Styles keeps prices affordable without cutting corners on cleanliness or service. The shop is a short walk from the barangay health centre.",
                'hours' => $standardHours($weekdayHours, $shortHours),
                'chairs' => 0, 'stations' => 3, 'capacity' => 9, 'price' => '₱',
                'status' => 'approved', 'featured' => 0, 'days' => 21,
                'lat' => 6.97700, 'lng' => 126.24200, 'landmark' => 'Mayo Road, beside the barangay health centre.',
            ],
            [
                'owner' => 'jomar@matilocator.test', 'category' => 'Barbershop',
                'name' => 'Southside Barber Co.', 'slug' => 'southside-barber-co',
                'address' => 'Cabuaya Road, Cabuaya, Mati City', 'barangay' => 'Cabuaya',
                'contact' => '0999 123 4567', 'email' => 'southside@barberco.ph',
                'description' => "A no-frills barbershop on Cabuaya Road with a loyal local following. Southside Barber Co. is the place for quick cuts, clean fades and beard trims. The barbers are patient with kids and first-time customers.",
                'hours' => $standardHours($shortHours, $shortHours),
                'chairs' => 3, 'stations' => 0, 'capacity' => 10, 'price' => '₱',
                'status' => 'approved', 'featured' => 0, 'days' => 19,
                'lat' => 6.91250, 'lng' => 126.23200, 'landmark' => 'Cabuaya Road, near the southbound bus stop.',
            ],
            [
                'owner' => 'liza@matilocator.test', 'category' => 'Hair Salon',
                'name' => 'Studio Bloom Hair & Makeup', 'slug' => 'studio-bloom-hair-and-makeup',
                'address' => 'Mabini Street, Poblacion, Mati City', 'barangay' => 'Central (Poblacion)',
                'contact' => '0918 234 5678', 'email' => 'studio@bloom.ph',
                'description' => "A small studio on Mabini Street for hair and makeup that photographs well. Studio Bloom is a go-to for bridal hair, event makeup and polished blowouts. Book ahead during graduation and fiesta season.",
                'hours' => $standardHours($salonHours, $shortHours),
                'chairs' => 0, 'stations' => 4, 'capacity' => 12, 'price' => '₱₱₱',
                'status' => 'approved', 'featured' => 0, 'days' => 17,
                'lat' => 6.95720, 'lng' => 126.22310, 'landmark' => 'Mabini Street, above the coffee shop.',
            ],
        ];

        $shopStmt = $pdo->prepare(
            'INSERT INTO shops
                (owner_id, category_id, name, slug, address, barangay, contact_number, email, description,
                 operating_hours, chairs, stations, capacity, price_range, status, rejection_reason,
                 is_featured, approved_by, approved_at, created_at, updated_at)
             VALUES
                (:owner_id, :category_id, :name, :slug, :address, :barangay, :contact, :email, :description,
                 :hours, :chairs, :stations, :capacity, :price, :status, :rejection,
                 :featured, :approved_by, :approved_at, :created, :updated)'
        );

        $locationStmt = $pdo->prepare(
            'INSERT INTO shop_locations (shop_id, latitude, longitude, landmark, created_at, updated_at)
             VALUES (:shop_id, :lat, :lng, :landmark, :created, :updated)'
        );

        $shopIds = [];
        foreach ($shops as $s) {
            $created = gmdate('Y-m-d H:i:s', time() - ($s['days'] * 86400));
            $approvedAt = $s['status'] === 'approved'
                ? gmdate('Y-m-d H:i:s', time() - (($s['days'] - 1) * 86400))
                : null;

            $price = $s['price'];
            if (!in_array($price, ['₱', '₱₱', '₱₱₱'], true)) {
                $price = '₱';
            }

            $shopStmt->execute([
                ':owner_id'    => $ownerIds[$s['owner']],
                ':category_id' => $categoryIds[$s['category']],
                ':name'        => $s['name'],
                ':slug'        => $s['slug'],
                ':address'     => $s['address'],
                ':barangay'    => $s['barangay'],
                ':contact'     => $s['contact'],
                ':email'       => $s['email'],
                ':description' => $s['description'],
                ':hours'       => $s['hours'],
                ':chairs'      => $s['chairs'],
                ':stations'    => $s['stations'],
                ':capacity'    => $s['capacity'],
                ':price'       => $price,
                ':status'      => $s['status'],
                ':rejection'   => $s['status'] === 'rejected' ? 'Incomplete business permit and unclear shop location. Please resubmit with complete requirements.' : null,
                ':featured'    => $s['featured'],
                ':approved_by' => $s['status'] === 'approved' ? $adminId : null,
                ':approved_at' => $approvedAt,
                ':created'     => $created,
                ':updated'     => $approvedAt ?? $created,
            ]);
            $shopId = (int) $pdo->lastInsertId();
            $shopIds[$s['name']] = $shopId;

            $locationStmt->execute([
                ':shop_id'  => $shopId,
                ':lat'      => $s['lat'],
                ':lng'      => $s['lng'],
                ':landmark' => $s['landmark'],
                ':created'  => $created,
                ':updated'  => $created,
            ]);
        }

        // -----------------------------------------------------------------
        // Photos (seeded illustrated gallery images)
        // -----------------------------------------------------------------
        $photoAssignments = [
            'Blade & Fade Barbershop'   => [['barbershop-01.svg', 'Barber chairs and mirrors'], ['barbershop-02.svg', 'The lounge and waiting area'], ['barbershop-03.svg', 'Tools of the trade']],
            "The Gentleman's Chair"      => [['barbershop-04.svg', 'Private cutting room'], ['barbershop-05.svg', 'Classic shave station'], ['barbershop-06.svg', 'Warm wood interior']],
            'Glow Beauty Salon'          => [['salon-01.svg', 'Styling stations'], ['salon-02.svg', 'Colour bar'], ['salon-03.svg', 'Reception area']],
            'Studio 126 Hair & Beauty'   => [['salon-04.svg', 'Bright salon floor'], ['salon-05.svg', 'Wash and treatment area'], ['salon-06.svg', 'Retail shelf']],
            'Coastal Cuts Barbershop'    => [['barbershop-01.svg', 'Beachside barber chairs'], ['barbershop-04.svg', 'Open-air waiting deck'], ['barbershop-06.svg', 'Coastal details']],
            'Mati Nail & Spa Lounge'     => [['salon-02.svg', 'Nail care stations'], ['salon-03.svg', 'Relaxation lounge'], ['salon-05.svg', 'Private treatment room']],
            'Sharp Cuts Barbershop'      => [['barbershop-02.svg', 'Five working chairs'], ['barbershop-05.svg', 'Busy afternoon shift'], ['barbershop-01.svg', 'Shop front']],
            'Lush Locks Hair Studio'     => [['salon-01.svg', 'Colour and cut station'], ['salon-04.svg', 'The studio floor'], ['salon-06.svg', 'Product shelf']],
            'Fade Factory'               => [['barbershop-03.svg', 'Fit-out in progress']],
            'The Crown Room'             => [['salon-03.svg', 'Planned reception area']],
        ];

        $photoStmt = $pdo->prepare(
            'INSERT INTO shop_photos (shop_id, file_path, caption, is_cover, sort_order, created_at)
             VALUES (:shop_id, :path, :caption, :cover, :sort, :created)'
        );

        foreach ($photoAssignments as $shopName => $photos) {
            if (!isset($shopIds[$shopName])) {
                continue;
            }
            foreach ($photos as $i => $photo) {
                $photoStmt->execute([
                    ':shop_id' => $shopIds[$shopName],
                    ':path'    => 'assets/img/shops/' . $photo[0],
                    ':caption' => $photo[1],
                    ':cover'   => $i === 0 ? 1 : 0,
                    ':sort'    => $i,
                    ':created' => gmdate('Y-m-d H:i:s', time() - 20 * 86400),
                ]);
            }
        }

        // -----------------------------------------------------------------
        // Services
        // -----------------------------------------------------------------
        $serviceData = [
            'Blade & Fade Barbershop' => [
                ['Classic Haircut', 'Scissor or clipper cut with a clean finish.', 150, 30],
                ['Skin Fade', 'Sharp, blended fade with a line-up.', 180, 40],
                ['Haircut + Beard Trim', 'Full cut with beard shaping and hot towel.', 250, 50],
                ['Hot Towel Shave', 'Traditional straight-razor shave.', 200, 30],
                ['Hair Colour', 'Full grey coverage or fashion colour.', 650, 90],
                ["Kids' Haircut", 'For children 12 and under.', 120, 25],
            ],
            "The Gentleman's Chair" => [
                ['Signature Cut', 'Consultation, cut, wash and style.', 200, 45],
                ['Gentleman\'s Fade', 'Precision fade with razor line-up.', 180, 40],
                ['Beard Sculpt', 'Beard trim, shape and conditioning.', 150, 25],
                ['Cut + Straight Shave', 'The full barbering ritual.', 300, 60],
                ['Charcoal Facial', 'Deep-cleansing facial for men.', 350, 45],
            ],
            'Glow Beauty Salon' => [
                ['Haircut & Blow Dry', 'Cut, wash and professional blow dry.', 350, 45],
                ['Hair Colour', 'Single-process colour with gloss.', 1200, 120],
                ['Hair Spa', 'Deep-conditioning treatment and scalp massage.', 600, 60],
                ['Bridal Makeup', 'Trial, full-day makeup and touch-up kit.', 2500, 180],
                ['Classic Facial', 'Cleanse, exfoliate, mask and moisturise.', 500, 60],
                ['Manicure', 'Shape, cuticle care and polish.', 180, 30],
                ['Pedicure', 'Soak, scrub, shape and polish.', 220, 40],
            ],
            'Studio 126 Hair & Beauty' => [
                ["Ladies' Haircut", 'Consultation, cut and style.', 250, 45],
                ['Rebond', 'Smoothing treatment for straight, sleek hair.', 2500, 180],
                ['Digital Perm', 'Long-lasting curls with digital rods.', 2800, 210],
                ['Hair Colour', 'Ammonia-free colour service.', 1400, 120],
                ['Blow Dry', 'Wash and professional blowout.', 200, 30],
                ['Event Makeup', 'Soft glam makeup for events.', 900, 60],
            ],
            'Coastal Cuts Barbershop' => [
                ['Beach Cut', 'Relaxed cut with a sea breeze.', 180, 35],
                ['Skin Fade', 'Clean fade and line-up.', 200, 40],
                ['Beard Trim', 'Quick beard tidy-up.', 120, 20],
                ['Haircut + Wash', 'Cut, shampoo and towel dry.', 230, 40],
                ["Kids' Cut", 'For children 12 and under.', 130, 25],
            ],
            'Sharp Cuts Barbershop' => [
                ['Classic Cut', 'Everyday cut, finished clean.', 130, 25],
                ['Fade', 'Clipper fade and line-up.', 160, 35],
                ['Clean Shave', 'Razor shave with hot towel.', 100, 20],
                ['Hair Colour', 'Basic black or brown colour.', 500, 75],
                ['Head & Shoulder Massage', '10-minute relaxing massage.', 120, 15],
            ],
            'Lush Locks Hair Studio' => [
                ['Haircut', 'Consultation, precision cut and style.', 300, 45],
                ['Hair Spa', 'Repair treatment and scalp massage.', 650, 60],
                ['Balayage', 'Hand-painted dimensional colour.', 2200, 180],
                ['Blowout', 'Wash and smooth blowout.', 250, 30],
                ['Keratin Treatment', 'Frizz-reducing smoothing treatment.', 1800, 150],
            ],
            'Fade Factory' => [
                ['Basic Cut', 'Clean everyday cut.', 120, 25],
                ['Skin Fade', 'Modern fade and line-up.', 150, 35],
            ],
            'The Crown Room' => [
                ['Event Makeup', 'Full glam makeup for events.', 800, 60],
            ],
        ];

        $serviceStmt = $pdo->prepare(
            'INSERT INTO services (shop_id, name, description, price, duration_minutes, is_active, created_at)
             VALUES (:shop_id, :name, :description, :price, :duration, 1, :created)'
        );

        foreach ($serviceData as $shopName => $services) {
            if (!isset($shopIds[$shopName])) {
                continue;
            }
            foreach ($services as $svc) {
                $serviceStmt->execute([
                    ':shop_id'     => $shopIds[$shopName],
                    ':name'        => $svc[0],
                    ':description' => $svc[1],
                    ':price'       => $svc[2],
                    ':duration'    => $svc[3],
                    ':created'     => gmdate('Y-m-d H:i:s', time() - 18 * 86400),
                ]);
            }
        }

        // -----------------------------------------------------------------
        // Reviews + ratings
        // -----------------------------------------------------------------
        $reviewPool = [
            ['Absolutely worth it', "Walked in on a Saturday afternoon and was seated within ten minutes. My barber actually listened to what I asked for — best cut I've had in Mati.", 5],
            ['Clean and professional', 'The shop is spotless and the staff are very welcoming. Prices are fair for the quality of service you get.', 5],
            ['Great experience', 'Loved the atmosphere and the attention to detail. Will definitely come back with my brothers.', 4],
            ['Good service, long wait', 'The haircut was excellent but I waited almost 40 minutes even with an appointment. Go early on weekends.', 4],
            ['Friendly staff', 'Everyone was so kind and patient with my son. He usually hates getting a haircut but left smiling.', 5],
            ['Solid neighbourhood spot', 'Reliable cuts at a fair price. Not fancy, but the barbers know what they are doing.', 4],
            ['Lovely salon', 'The stylist took time to understand the look I wanted and the colour came out beautifully.', 5],
            ['Will return', 'Very relaxing environment and the massage at the end was a nice surprise. Recommended.', 5],
            ['Decent, could improve', 'The service was fine but the air conditioning was not working during my visit. Still a good cut.', 3],
            ['Best in the city', "I've tried several places around Poblacion and this is by far the most consistent. Highly recommended.", 5],
            ['Hidden gem', 'Found this place through the locator and I am glad I did. Easy to find, fair prices, great result.', 5],
            ['Relaxing spa day', 'Booked a manicure and foot spa — left feeling completely refreshed. Very hygienic tools too.', 5],
        ];

        $reviewStmt = $pdo->prepare(
            'INSERT INTO reviews (shop_id, user_id, title, body, status, created_at, updated_at)
             VALUES (:shop_id, :user_id, :title, :body, :status, :created, :updated)'
        );
        $ratingStmt = $pdo->prepare(
            'INSERT INTO ratings (shop_id, user_id, review_id, stars, created_at, updated_at)
             VALUES (:shop_id, :user_id, :review_id, :stars, :created, :updated)'
        );

        $reviewUsers = [
            'customer@matilocator.test', 'brian@example.com', 'chloe@example.com',
            'dennis@example.com', 'erika@example.com', 'paolo@example.com', 'sofia@example.com',
        ];

        $reviewPlan = [
            'Blade & Fade Barbershop' => [0, 1, 2, 3],
            "The Gentleman's Chair"   => [4, 5, 9],
            'Glow Beauty Salon'       => [6, 8, 10, 11],
            'Studio 126 Hair & Beauty'=> [6, 7, 3],
            'Coastal Cuts Barbershop' => [0, 2, 4, 7],
            'Sharp Cuts Barbershop'   => [2, 5, 8, 9],
            'Lush Locks Hair Studio'  => [6, 10, 7],
        ];

        foreach ($reviewPlan as $shopName => $reviewIndexes) {
            if (!isset($shopIds[$shopName])) {
                continue;
            }
            $shopId = $shopIds[$shopName];
            foreach ($reviewIndexes as $position => $reviewIndex) {
                $userEmail = $reviewUsers[$position % count($reviewUsers)];
                $review = $reviewPool[$reviewIndex % count($reviewPool)];
                $created = gmdate('Y-m-d H:i:s', time() - ((3 + ($position * 4) + ($shopId % 5)) * 86400));
                $status = 'published';
                // One hidden review so admins have something to moderate on day one.
                if ($shopName === 'Glow Beauty Salon' && $position === 2) {
                    $status = 'hidden';
                }
                $reviewStmt->execute([
                    ':shop_id' => $shopId,
                    ':user_id' => $userIds[$userEmail],
                    ':title'   => $review[0],
                    ':body'    => $review[1],
                    ':status'  => $status,
                    ':created' => $created,
                    ':updated' => $created,
                ]);
                $ratingStmt->execute([
                    ':shop_id'   => $shopId,
                    ':user_id'   => $userIds[$userEmail],
                    ':review_id' => (int) $pdo->lastInsertId(),
                    ':stars'     => $review[2],
                    ':created'   => $created,
                    ':updated'   => $created,
                ]);
            }
        }

        // -----------------------------------------------------------------
        // Demo API key (documented in README)
        // -----------------------------------------------------------------
        $demoKey = 'mati_0123456789abcdef0123456789ab';
        $keyStmt = $pdo->prepare(
            'INSERT INTO api_keys (user_id, name, key_prefix, key_hash, scopes, created_at)
             VALUES (:user_id, :name, :prefix, :hash, :scopes, :created)'
        );
        $keyStmt->execute([
            ':user_id' => $adminId,
            ':name'    => 'Demo integration key',
            ':prefix'  => substr($demoKey, 0, 14),
            ':hash'    => hash('sha256', $demoKey),
            ':scopes'  => 'shops:read,shops:write,shops:delete,categories:read',
            ':created' => gmdate('Y-m-d H:i:s'),
        ]);

        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}
