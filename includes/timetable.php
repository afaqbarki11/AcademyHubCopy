<?php

function generate_section_timetable(array $sections, array $active_students_by_section): array
{
    $section_map = [];
    foreach ($sections as $section) {
        $section_id = (int) $section['id'];
        $section_map[$section_id] = [
            'id' => $section_id,
            'teacher_id' => $section['teacher_id'] === null ? null : (int) $section['teacher_id'],
        ];
    }

    $neighbors = array_fill_keys(array_keys($section_map), []);
    $connect_sections = static function (array $section_ids) use (&$neighbors): void {
        $section_ids = array_values(array_unique(array_map('intval', $section_ids)));
        $count = count($section_ids);
        for ($left = 0; $left < $count; $left++) {
            for ($right = $left + 1; $right < $count; $right++) {
                $neighbors[$section_ids[$left]][$section_ids[$right]] = true;
                $neighbors[$section_ids[$right]][$section_ids[$left]] = true;
            }
        }
    };

    $teacher_sections = [];
    foreach ($section_map as $section) {
        if ($section['teacher_id'] !== null) {
            $teacher_sections[$section['teacher_id']][] = $section['id'];
        }
    }
    foreach ($teacher_sections as $section_ids) {
        $connect_sections($section_ids);
    }

    $student_sections = [];
    foreach ($active_students_by_section as $section_id => $student_ids) {
        foreach ($student_ids as $student_id) {
            $student_sections[(int) $student_id][] = (int) $section_id;
        }
    }
    foreach ($student_sections as $section_ids) {
        $connect_sections($section_ids);
    }

    $sections_to_schedule = array_values($section_map);
    usort($sections_to_schedule, static function (array $left, array $right) use ($neighbors): int {
        $degree_difference = count($neighbors[$right['id']]) - count($neighbors[$left['id']]);
        return $degree_difference !== 0
            ? $degree_difference
            : $left['id'] <=> $right['id'];
    });

    $assigned = [];
    foreach ($sections_to_schedule as $section) {
        $section_id = $section['id'];
        $slot_found = false;

        for ($day = 1; $day <= 5 && !$slot_found; $day++) {
            for ($start = 8 * 60; $start + 45 <= 17 * 60; $start += 45) {
                $end = $start + 45;
                $has_conflict = false;

                foreach ($neighbors[$section_id] as $neighbor_id => $_connected) {
                    if (
                        isset($assigned[$neighbor_id])
                        && $assigned[$neighbor_id]['day'] === $day
                        && $start < $assigned[$neighbor_id]['end']
                        && $assigned[$neighbor_id]['start'] < $end
                    ) {
                        $has_conflict = true;
                        break;
                    }
                }

                if (!$has_conflict) {
                    $assigned[$section_id] = [
                        'day' => $day,
                        'start' => $start,
                        'end' => $end,
                    ];
                    $slot_found = true;
                    break;
                }
            }
        }

        if (!$slot_found) {
            throw new RuntimeException(
                'Could not schedule every section without conflicts. The current timetable was kept unchanged.'
            );
        }
    }

    return $assigned;
}
