<?php

namespace App\Services;

class ShiftCodeResolver
{
    public function resolve(string $rawCode): ?array
    {
        $code = strtoupper(trim($rawCode));

        if ($code === '') {
            return null;
        }

        if ($code === 'L0') {
            return $this->payload($code, 'Coordinador', 10.5);
        }

        if (preg_match('/^L[1-9][0-9]*$/', $code) === 1) {
            return $this->payload($code, 'Responsable', 10.5);
        }

        if (preg_match('/^B[0-9]+$/', $code) === 1 || $code === 'TB') {
            return $this->payload($code, 'Socorrista', 10.5);
        }

        if ($code === 'SG' || $code === 'DB') {
            return $this->payload($code, 'Socorrista', 8.5);
        }

        if (preg_match('/^M[0-9]+$/', $code) === 1) {
            return $this->payload($code, 'Patron', 10.5);
        }

        if (preg_match('/^E[0-9]+$/', $code) === 1) {
            return $this->payload($code, 'Enfermero/a', 10.5);
        }

        return null;
    }

    private function payload(string $code, string $role, float $hours): array
    {
        return [
            'code' => $code,
            'role' => $role,
            'hours' => $hours,
        ];
    }
}
