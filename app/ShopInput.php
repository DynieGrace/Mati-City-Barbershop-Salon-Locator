<?php
declare(strict_types=1);

namespace App;

final class ShopInput
{
    /** Normalise shop form input from $_POST. */
    public static function fromRequest(): array
    {
        return self::fromArray($_POST);
    }

    /**
     * Normalise shop input from a form array or a decoded JSON API payload.
     * Keeping this separate means the same validation rules serve HTML forms
     * and the JSON API.
     */
    public static function fromArray(array $data): array
    {
        $rawHours = $data['hours'] ?? [];
        $hours = [];
        foreach (array_keys(week_days()) as $day) {
            $row = is_array($rawHours) ? ($rawHours[$day] ?? []) : [];
            $hours[$day] = [
                'closed' => isset($row['closed']) && (bool) $row['closed'],
                'open'   => substr((string) ($row['open'] ?? '09:00'), 0, 5),
                'close'  => substr((string) ($row['close'] ?? '19:00'), 0, 5),
            ];
        }

        return [
            'name'            => (string) self::field($data, 'name'),
            'category_id'     => (int) self::field($data, 'category_id', 0),
            'description'     => (string) self::field($data, 'description'),
            'contact_number'  => (string) self::field($data, 'contact_number'),
            'email'           => (string) self::field($data, 'email'),
            'address'         => (string) self::field($data, 'address'),
            'barangay'        => (string) self::field($data, 'barangay'),
            'landmark'        => (string) self::field($data, 'landmark'),
            'latitude'        => (string) self::field($data, 'latitude'),
            'longitude'       => (string) self::field($data, 'longitude'),
            'chairs'          => (string) self::field($data, 'chairs', '0'),
            'stations'        => (string) self::field($data, 'stations', '0'),
            'capacity'        => (string) self::field($data, 'capacity', '10'),
            'price_range'     => (string) self::field($data, 'price_range', '₱₱'),
            'hours'           => $hours,
            'owner_id'        => (int) self::field($data, 'owner_id', 0),
            'status'          => (string) self::field($data, 'status', 'pending'),
            'is_featured'     => !empty($data['is_featured']) ? 1 : 0,
        ];
    }

    private static function field(array $data, string $key, mixed $default = ''): mixed
    {
        $value = $data[$key] ?? $default;
        return is_string($value) ? trim($value) : $value;
    }

    /** Validate normalised shop input. */
    public static function validate(array $input, bool $admin = false): array
    {
        $errors = [];

        if (mb_strlen($input['name']) < 3) {
            $errors['name'] = 'Enter the shop name (at least 3 characters).';
        } elseif (mb_strlen($input['name']) > 120) {
            $errors['name'] = 'Shop names must be 120 characters or fewer.';
        }

        $categoryIds = array_map('intval', array_column(
            db()->query('SELECT id FROM shop_categories')->fetchAll(),
            'id'
        ));
        if (!in_array((int) $input['category_id'], $categoryIds, true)) {
            $errors['category_id'] = 'Choose a valid shop category.';
        }

        if (mb_strlen($input['description']) < 20) {
            $errors['description'] = 'Tell customers a little more about the shop (at least 20 characters).';
        } elseif (mb_strlen($input['description']) > 4000) {
            $errors['description'] = 'Descriptions must be 4,000 characters or fewer.';
        }

        if (mb_strlen($input['contact_number']) < 7 || mb_strlen($input['contact_number']) > 30) {
            $errors['contact_number'] = 'Enter a valid contact number.';
        } elseif (!preg_match('/^[0-9+()\s.-]{7,30}$/', $input['contact_number'])) {
            $errors['contact_number'] = 'Use digits, spaces, +, -, ( or ) only.';
        }

        if ($input['email'] !== '' && !filter_var($input['email'], FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Enter a valid email address.';
        }

        if (mb_strlen($input['address']) < 6) {
            $errors['address'] = 'Enter the complete street address.';
        } elseif (mb_strlen($input['address']) > 220) {
            $errors['address'] = 'Addresses must be 220 characters or fewer.';
        }

        if (!in_array($input['barangay'], mati_barangays(), true)) {
            $errors['barangay'] = 'Choose a barangay in Mati City.';
        }

        if (mb_strlen($input['landmark']) > 220) {
            $errors['landmark'] = 'Keep the landmark under 220 characters.';
        }

        $lat = is_numeric($input['latitude']) ? (float) $input['latitude'] : null;
        $lng = is_numeric($input['longitude']) ? (float) $input['longitude'] : null;
        $bounds = config('city_bounds');

        if ($lat === null || $lng === null) {
            $errors['latitude'] = 'Pin the shop location on the map.';
        } elseif ($lat < $bounds['south'] || $lat > $bounds['north'] || $lng < $bounds['west'] || $lng > $bounds['east']) {
            $errors['latitude'] = 'The pinned location must be within Mati City, Davao Oriental.';
        }

        foreach (['chairs' => 'barber chairs', 'stations' => 'salon stations', 'capacity' => 'customer capacity'] as $field => $label) {
            if (!preg_match('/^\d+$/', (string) $input[$field])) {
                $errors[$field] = 'Enter a whole number for the ' . $label . '.';
            }
        }

        if (!isset($errors['chairs']) && !isset($errors['stations'])) {
            $chairs = (int) $input['chairs'];
            $stations = (int) $input['stations'];
            if ($chairs > 100 || $stations > 100) {
                $errors['chairs'] = 'Chairs/stations cannot exceed 100.';
            }
            if ($chairs + $stations < 1) {
                $errors['chairs'] = 'Add at least one barber chair or salon station.';
            }
        }

        if (!isset($errors['capacity'])) {
            $capacity = (int) $input['capacity'];
            if ($capacity < 1 || $capacity > 300) {
                $errors['capacity'] = 'Customer capacity must be between 1 and 300.';
            }
        }

        if (!in_array($input['price_range'], ['₱', '₱₱', '₱₱₱'], true)) {
            $errors['price_range'] = 'Choose a valid price range.';
        }

        foreach ($input['hours'] as $day => $row) {
            if ($row['closed']) {
                continue;
            }
            if (!preg_match('/^\d{2}:\d{2}$/', $row['open']) || !preg_match('/^\d{2}:\d{2}$/', $row['close'])) {
                $errors['hours'] = 'Choose valid opening and closing times.';
                break;
            }
            if (minutes_from_time($row['open']) === minutes_from_time($row['close'])) {
                $errors['hours'] = 'Opening and closing times cannot be the same.';
                break;
            }
        }

        if ($admin) {
            $ownerExists = (int) db()->query('SELECT COUNT(*) FROM shop_owners WHERE id = ' . (int) $input['owner_id'])->fetchColumn();
            if ($ownerExists === 0) {
                $errors['owner_id'] = 'Choose the shop owner for this listing.';
            }
            if (!in_array($input['status'], ['pending', 'approved', 'rejected', 'archived'], true)) {
                $errors['status'] = 'Choose a valid listing status.';
            }
        }

        return $errors;
       // return true;
    }

    /** Fields ready for an INSERT/UPDATE statement. */
    public static function toRow(array $input): array
    {
        return [
            'category_id'     => (int) $input['category_id'],
            'name'            => $input['name'],
            'address'         => $input['address'],
            'barangay'        => $input['barangay'],
            'contact_number'  => $input['contact_number'],
            'email'           => $input['email'] !== '' ? $input['email'] : null,
            'description'     => $input['description'],
            'operating_hours' => json_encode($input['hours'], JSON_UNESCAPED_UNICODE),
            'chairs'          => (int) $input['chairs'],
            'stations'        => (int) $input['stations'],
            'capacity'        => (int) $input['capacity'],
            'price_range'     => $input['price_range'],
            'landmark'        => $input['landmark'] !== '' ? $input['landmark'] : null,
            'latitude'        => (float) $input['latitude'],
            'longitude'       => (float) $input['longitude'],
        ];
    }
}
