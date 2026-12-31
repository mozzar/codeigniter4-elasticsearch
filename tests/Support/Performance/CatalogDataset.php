<?php

declare(strict_types=1);

namespace Tests\Support\Performance;

final class CatalogDataset
{
    public const TERM = 'wireless';

    public const STEM_TERM = 'keyboards';

    public const FUZZY_TERM = 'wirelss';

    public const MIN_PRICE = 40;

    /**
     * @return list<array{id: int, title: string, description: string, status: string, price: int, sku: string}>
     */
    public static function rows(int $count): array
    {
        $rows = [];

        for ($id = 1; $id <= $count; $id++) {
            $rows[] = self::row($id, $count);
        }

        return $rows;
    }

    /**
     * @return array{id: int, title: string, description: string, status: string, price: int, sku: string}
     */
    public static function row(int $id, int $count): array
    {
        $title       = 'Office cable model ' . $id;
        $description = str_repeat('Catalog item ' . $id . ' with copper cable and USB charger. ', 16);

        if (self::hasWirelessTitle($id, $count)) {
            $title = 'Wireless keyboard model ' . $id;
            $description .= 'This wireless keyboard includes bluetooth. ';
        } elseif (self::hasWirelessDescription($id, $count)) {
            $title = 'Office accessory model ' . $id;
            $description .= 'Includes a wireless mouse for the desk. ';
        } elseif (self::hasKeyboardTitle($id, $count)) {
            $title = 'Keyboard pack model ' . $id;
            $description .= 'Spare keyboard switches and a wrist rest. ';
        }

        return [
            'id'          => $id,
            'title'       => $title,
            'description' => $description,
            'status'      => $id % 5 === 0 ? 'draft' : 'active',
            'price'       => 10 + ($id % 90),
            'sku'         => 'SKU-' . $id,
        ];
    }

    public static function hasTerm(int $id, int $count): bool
    {
        return self::hasWirelessTitle($id, $count);
    }

    public static function hasWirelessTitle(int $id, int $count): bool
    {
        return self::inTail($id, $count) && $id % 8 === 1;
    }

    public static function hasWirelessDescription(int $id, int $count): bool
    {
        return self::inTail($id, $count) && $id % 8 === 3;
    }

    public static function hasKeyboardTitle(int $id, int $count): bool
    {
        return self::inTail($id, $count) && $id % 8 === 5;
    }

    public static function hasWireless(int $id, int $count): bool
    {
        return self::hasWirelessTitle($id, $count) || self::hasWirelessDescription($id, $count);
    }

    public static function hasKeyboard(int $id, int $count): bool
    {
        return self::hasWirelessTitle($id, $count) || self::hasKeyboardTitle($id, $count);
    }

    public static function expectedMatches(int $count): int
    {
        return self::countMatching($count, self::hasWireless(...));
    }

    public static function expectedStemMatches(int $count): int
    {
        return self::countMatching($count, self::hasKeyboard(...));
    }

    public static function expectedFilteredMatches(int $count): int
    {
        $matched = 0;

        for ($id = 1; $id <= $count; $id++) {
            $price = 10 + ($id % 90);

            if (self::hasWireless($id, $count) && $id % 5 !== 0 && $price >= self::MIN_PRICE) {
                $matched++;
            }
        }

        return $matched;
    }

    public static function likePattern(?string $term = null): string
    {
        return '%' . ($term ?? self::TERM) . '%';
    }

    private static function inTail(int $id, int $count): bool
    {
        $tail = min(2000, max(40, intdiv($count, 5)));

        return $id > ($count - $tail);
    }

    /**
     * @param callable(int, int): bool $predicate
     */
    private static function countMatching(int $count, callable $predicate): int
    {
        $matched = 0;

        for ($id = 1; $id <= $count; $id++) {
            if ($predicate($id, $count)) {
                $matched++;
            }
        }

        return $matched;
    }
}
