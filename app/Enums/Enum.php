<?php

namespace App\Enums;

use Illuminate\Support\Facades\Lang;

trait Enum
{
    public function trans()
    {
        $key = 'enums'.'.'.class_basename(static::class).'.'.$this->name;
        if (Lang::has($key)) {
            return __($key);
        }

        $key = 'enums'.'.'.$this->name;
        if (Lang::has($key)) {
            return __($key);
        }

        return $this->name;
    }

    public static function collection(): array
    {
        $result = [];
        foreach (self::cases() as $case) {
            $result[] = $case->resource();
        }

        return $result;
    }

    public static function toArray(): array
    {
        return once(function () {
            $result = [];
            foreach (self::cases() as $case) {
                $result[$case->name] = $case->trans();
            }

            return $result;
        });
    }

    public static function names(): array
    {
        return array_keys(static::toArray());
    }

    public function resource()
    {
        return [
            'name' => $this->name,
            'trans' => $this->trans(),
        ];
    }

    public static function fromString(string $name): ?self
    {
        foreach (self::cases() as $case) {
            if ($case->name === $name) {
                return $case;
            }
        }

        return null;
    }

    /**
     * Resolve an enum case from its translated label.
     */
    public static function fromTrans(?string $label): ?self
    {
        if ($label === '') {
            return null;
        }

        foreach (self::cases() as $case) {
            if ((string) $case->trans() === $label) {
                return $case;
            }
        }

        return null;
    }
}
