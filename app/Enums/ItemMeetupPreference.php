<?php

namespace App\Enums;

enum ItemMeetupPreference: string
{
    case PublicMeetup = 'public_meetup';
    case DoorPickup = 'door_pickup';
    case DoorDelivery = 'door_delivery';

    public function label(): string
    {
        return match ($this) {
            self::PublicMeetup => 'Pertemuan publik',
            self::DoorPickup => 'Pengambilan di rumah',
            self::DoorDelivery => 'Pengantaran sampai rumah',
        };
    }
}
