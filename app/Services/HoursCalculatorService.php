<?php

namespace App\Services;

class HoursCalculatorService
{
    public function calculate(array $employees): array
    {
        $report = [];

        foreach ($employees as $employeeData) {
            $normalHours = 0.0;
            $festiveHours = 0.0;
            $nonComputableHours = 0.0;
            $hoursByRole = [];
            $workedDays = [];

            foreach ($employeeData['entries'] as $entry) {
                $hours = (float) $entry['hours'];
                $role = (string) $entry['role'];

                if (!isset($hoursByRole[$role])) {
                    $hoursByRole[$role] = [
                        'normal_hours' => 0.0,
                        'festive_hours' => 0.0,
                        'total_hours' => 0.0,
                    ];
                }

                if ($entry['is_non_computable']) {
                    $nonComputableHours += $hours;
                    continue;
                }

                $dayKey = trim((string) ($entry['day'] ?? ''));

                if ($dayKey !== '') {
                    $workedDays[$dayKey] = true;
                }

                $hoursByRole[$role]['total_hours'] += $hours;

                if ($entry['is_festive']) {
                    $festiveHours += $hours;
                    $hoursByRole[$role]['festive_hours'] += $hours;
                } else {
                    $normalHours += $hours;
                    $hoursByRole[$role]['normal_hours'] += $hours;
                }
            }

            $report[] = [
                'employee' => $employeeData['employee'],
                'normal_hours' => $normalHours,
                'festive_hours' => $festiveHours,
                'total_hours' => $normalHours + $festiveHours,
                'non_computable_hours' => $nonComputableHours,
                'worked_days' => count($workedDays),
                'hours_by_role' => $hoursByRole,
                'entries' => $employeeData['entries'],
            ];
        }

        return $report;
    }
}
