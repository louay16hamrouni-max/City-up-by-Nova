<?php
declare(strict_types=1);

final class ServiceCatalog
{
    public const TYPES = [
        'taxi'        => ['Taxi', 'fa-taxi', 'Hail a licensed taxi and pay before you ride.'],
        'private_car' => ['Private car', 'fa-car-side', 'A car with a professional driver, by the hour.'],
        'hotel'       => ['Hotels', 'fa-hotel', 'Local hotels and guest houses across Tunisia.'],
        'reservation' => ['Reservations', 'fa-ticket', 'Tables, tours and tickets for city experiences.'],
    ];

    public const TAXIS = [
        'standard' => ['Standard taxi', 'fa-taxi', 1.000, 0.900, 'Up to 4 passengers'],
        'comfort'  => ['Comfort taxi', 'fa-car-side', 2.000, 1.200, 'Air-conditioned sedan'],
        'van'      => ['Family van', 'fa-van-shuttle', 3.000, 1.600, 'Up to 6 passengers'],
    ];

    public const CARS = [
        'sedan'   => ['Sedan with driver', 'fa-car-side', 25.000, 'Up to 3 passengers'],
        'suv'     => ['SUV with driver', 'fa-truck-monster', 40.000, 'Up to 4 passengers'],
        'minivan' => ['Minivan with driver', 'fa-van-shuttle', 55.000, 'Up to 7 passengers'],
        'luxury'  => ['Executive sedan', 'fa-gem', 85.000, 'Leather seats, bottled water'],
    ];

    public const HOTELS = [
        'dar-medina'  => ['Dar El Medina Boutique', 'Tunis', 4, 160.000],
        'marsa-sea'   => ['La Marsa Seaside', 'La Marsa', 5, 290.000],
        'sidi-guest'  => ['Sidi Bou Said Guest House', 'Sidi Bou Said', 3, 110.000],
        'hammamet'    => ['Hammamet Bay Resort', 'Hammamet', 5, 240.000],
        'sousse-palm' => ['Sousse Palm Hotel', 'Sousse', 4, 180.000],
        'djerba-sand' => ['Djerba Sands', 'Djerba', 5, 310.000],
    ];

    public const EXPERIENCES = [
        'sidi-dinner'  => ['Rooftop dinner in Sidi Bou Said', 'Restaurant table', 'fa-utensils', 28.000],
        'medina-tour'  => ['Guided Medina walking tour', 'City tour', 'fa-person-walking', 18.000],
        'carthage-eve' => ['Carthage evening concert', 'Event ticket', 'fa-music', 35.000],
        'hammam-spa'   => ['Traditional hammam and spa', 'Wellness', 'fa-spa', 45.000],
    ];

    public const ROUTES = [
        ['Tunis centre → Tunis-Carthage Airport', 'Tunis centre', 'Tunis-Carthage Airport', 9],
        ['Tunis centre → La Marsa', 'Tunis centre', 'La Marsa', 18],
        ['Tunis centre → Hammamet', 'Tunis centre', 'Hammamet', 65],
        ['Tunis centre → Bizerte', 'Tunis centre', 'Bizerte', 65],
        ['Tunis centre → Sousse', 'Tunis centre', 'Sousse', 140],
    ];

    public static function discountPercent(string $type, SubscriptionPackModel $pack): int
    {
        return in_array($type, ['taxi', 'private_car'], true) ? $pack->getRideDiscount() : $pack->getHotelDiscount();
    }

    public static function validate(string $type, array $in): array
    {
        $errors = [];
        $now = new DateTimeImmutable('now');
        $today = $now->setTime(0, 0);

        if ($type === 'taxi') {
            if (!isset(self::TAXIS[$in['category'] ?? ''])) {
                $errors[] = 'Please choose a taxi category.';
            }
            $errors[] = Validator::text($in['from'] ?? '', 'Pick-up point', 3, 80);
            $errors[] = Validator::text($in['to'] ?? '', 'Destination', 3, 80);
            if (mb_strtolower($in['from'] ?? '') === mb_strtolower($in['to'] ?? '') && ($in['from'] ?? '') !== '') {
                $errors[] = 'Pick-up point and destination must be different.';
            }
            if (!preg_match('/^\d{1,3}(\.\d)?$/D', $in['km'] ?? '') || (float) $in['km'] < 1 || (float) $in['km'] > 300) {
                $errors[] = 'Distance must be between 1 and 300 km.';
            }
            $errors[] = self::validateWhen($in['when'] ?? '', 30);
        } elseif ($type === 'private_car') {
            if (!isset(self::CARS[$in['category'] ?? ''])) {
                $errors[] = 'Please choose a car category.';
            }
            $errors[] = Validator::text($in['from'] ?? '', 'Pick-up address', 3, 80);
            $errors[] = Validator::intRange($in['hours'] ?? '', 2, 12, 'Duration (hours)');
            $errors[] = self::validateWhen($in['when'] ?? '', 90);
        } elseif ($type === 'hotel') {
            if (!isset(self::HOTELS[$in['item'] ?? ''])) {
                $errors[] = 'Please choose a hotel.';
            }
            $errors[] = Validator::intRange($in['guests'] ?? '', 1, 6, 'Guests');
            $in_ = DateTimeImmutable::createFromFormat('!Y-m-d', $in['checkin'] ?? '');
            $out = DateTimeImmutable::createFromFormat('!Y-m-d', $in['checkout'] ?? '');
            if (!$in_ || $in_->format('Y-m-d') !== ($in['checkin'] ?? '')) {
                $errors[] = 'Check-in date is not valid.';
            } elseif ($in_ < $today) {
                $errors[] = 'Check-in cannot be in the past.';
            } elseif ($in_ > $today->modify('+365 days')) {
                $errors[] = 'Check-in must be within the next 12 months.';
            }
            if (!$out || $out->format('Y-m-d') !== ($in['checkout'] ?? '')) {
                $errors[] = 'Check-out date is not valid.';
            } elseif ($in_ && $out <= $in_) {
                $errors[] = 'Check-out must be after check-in.';
            } elseif ($in_ && $out > $in_->modify('+30 days')) {
                $errors[] = 'A single booking cannot exceed 30 nights.';
            }
        } elseif ($type === 'reservation') {
            if (!isset(self::EXPERIENCES[$in['item'] ?? ''])) {
                $errors[] = 'Please choose an experience.';
            }
            $errors[] = Validator::intRange($in['people'] ?? '', 1, 10, 'Number of people');
            $d = DateTimeImmutable::createFromFormat('!Y-m-d', $in['date'] ?? '');
            if (!$d || $d->format('Y-m-d') !== ($in['date'] ?? '')) {
                $errors[] = 'Date is not valid.';
            } elseif ($d < $today) {
                $errors[] = 'The date cannot be in the past.';
            } elseif ($d > $today->modify('+180 days')) {
                $errors[] = 'Reservations open up to 6 months ahead.';
            }
        } else {
            $errors[] = 'Unknown service.';
        }
        return Validator::collect(...$errors);
    }

    private static function validateWhen(string $value, int $maxDays): ?string
    {
        $d = DateTimeImmutable::createFromFormat('Y-m-d\TH:i', $value);
        if (!$d || $d->format('Y-m-d\TH:i') !== $value) {
            return 'Please choose a valid date and time.';
        }
        $now = new DateTimeImmutable('now');
        if ($d < $now->modify('-5 minutes')) {
            return 'The date and time cannot be in the past.';
        }
        if ($d > $now->modify('+' . $maxDays . ' days')) {
            return 'You can book at most ' . $maxDays . ' days ahead.';
        }
        return null;
    }

    public static function nights(string $checkin, string $checkout): int
    {
        $a = DateTimeImmutable::createFromFormat('!Y-m-d', $checkin);
        $b = DateTimeImmutable::createFromFormat('!Y-m-d', $checkout);
        return ($a && $b) ? (int) $a->diff($b)->days : 0;
    }

    public static function quote(string $type, array $in, SubscriptionPackModel $pack): array
    {
        $subtotal = 0.0;
        $description = '';
        if ($type === 'taxi') {
            [$name, , $base, $perKm] = self::TAXIS[$in['category']];
            $km = (float) $in['km'];
            $subtotal = $base + $perKm * $km;
            $description = $name . ' · ' . $in['from'] . ' → ' . $in['to'] . ' · ' . rtrim(rtrim(number_format($km, 1, '.', ''), '0'), '.') . ' km · ' . str_replace('T', ' ', $in['when']);
        } elseif ($type === 'private_car') {
            [$name, , $perHour] = self::CARS[$in['category']];
            $hours = (int) $in['hours'];
            $subtotal = $perHour * $hours;
            $description = $name . ' · ' . $hours . ' h from ' . $in['from'] . ' · ' . str_replace('T', ' ', $in['when']);
        } elseif ($type === 'hotel') {
            [$name, $city, $stars, $night] = self::HOTELS[$in['item']];
            $nights = self::nights($in['checkin'], $in['checkout']);
            $subtotal = $night * $nights;
            $description = $name . ' (' . $city . ') · ' . $nights . ' night' . ($nights > 1 ? 's' : '') . ' · ' . $in['checkin'] . ' → ' . $in['checkout'] . ' · ' . (int) $in['guests'] . ' guest(s)';
        } elseif ($type === 'reservation') {
            [$name, $kind, , $price] = self::EXPERIENCES[$in['item']];
            $people = (int) $in['people'];
            $subtotal = $price * $people;
            $description = $name . ' · ' . $people . ' people · ' . $in['date'];
        }
        $subtotal = round($subtotal, 3);
        $percent = self::discountPercent($type, $pack);
        $discount = round($subtotal * $percent / 100, 3);
        return [
            'subtotal' => $subtotal, 'percent' => $percent, 'discount' => $discount,
            'total' => round($subtotal - $discount, 3), 'description' => mb_substr($description, 0, 200),
        ];
    }
}
