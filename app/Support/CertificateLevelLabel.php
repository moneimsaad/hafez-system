<?php

namespace App\Support;

class CertificateLevelLabel
{
    public static function format(?string $name, ?string $scope): string
    {
        $name = self::normalize($name);
        $scope = self::normalize($scope);

        if ($name === '') {
            return $scope;
        }

        if ($scope === '' || mb_strtolower($name) === mb_strtolower($scope)) {
            return $name;
        }

        return $name.' — '.$scope;
    }

    private static function normalize(?string $value): string
    {
        return trim((string) preg_replace('/\s+/u', ' ', (string) $value));
    }
}
