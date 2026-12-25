<?php

namespace App\Support;

class AssessmentRubric
{
    public const EXAMINERS = 2;

    public const SECTIONS = [
        'A' => [
            'title' => 'Soft Skill (Industri)',
            'mentor' => 'industry',
            'numbered' => true,
            'items' => [
                'kemandirian' => 'Kemandirian',
                'gotong_royong' => 'Gotong Royong/Kerjasama',
                'kejujuran' => 'Kejujuran',
                'kedisiplinan' => 'Kedisiplinan',
                'komunikasi' => 'Komunikasi',
            ],
        ],
        'B' => [
            'title' => 'Keselamatan, Kesehatan Kerja dan Lingkungan Hidup & Norma Keseharian (Industri)',
            'mentor' => 'industry',
            'numbered' => false,
            'items' => ['k3lh' => 'Keselamatan, Kesehatan Kerja dan Lingkungan Hidup & Norma Keseharian'],
        ],
        'C' => [
            'title' => 'Kewirausahaan (Industri)',
            'mentor' => 'industry',
            'numbered' => false,
            'items' => ['kewirausahaan' => 'Kewirausahaan'],
        ],
        'D' => [
            'title' => 'Laporan (Penguji Sekolah)',
            'mentor' => 'school',
            'numbered' => true,
            'items' => [
                'kerapian' => 'Kerapian',
                'isi_laporan' => 'Isi Laporan',
                'kelengkapan' => 'Kelengkapan',
                'teknik_penulisan' => 'Teknik Penulisan',
                'project' => 'Project',
                'absensi' => 'Absensi',
            ],
        ],
    ];

    public const CRITERIA = ['Cukup', 'Baik', 'Sangat Baik'];

    public static function sectionsFor(string $mentorType): array
    {
        return array_filter(self::SECTIONS, fn (array $section): bool => $section['mentor'] === $mentorType);
    }

    public static function rules(string $mentorType): array
    {
        $rules = ['scores' => ['required', 'array']];

        foreach (self::sectionsFor($mentorType) as $section) {
            foreach (array_keys($section['items']) as $key) {
                $rules["scores.{$key}"] = $mentorType === 'school'
                    ? ['required', 'array', 'size:'.self::EXAMINERS]
                    : ['required', 'integer', 'min:0', 'max:100'];
                if ($mentorType === 'school') {
                    $rules["scores.{$key}.*"] = ['required', 'integer', 'min:0', 'max:100'];
                }
            }
        }

        return $rules;
    }

    public static function attributes(string $mentorType): array
    {
        $attributes = [];

        foreach (self::sectionsFor($mentorType) as $section) {
            foreach ($section['items'] as $key => $label) {
                $attributes["scores.{$key}"] = $label;
                foreach (range(1, self::EXAMINERS) as $examiner) {
                    $attributes["scores.{$key}.".($examiner - 1)] = "{$label} (Penguji {$examiner})";
                }
            }
        }

        return $attributes;
    }

    public static function normalize(string $mentorType, array $scores): array
    {
        $normalized = [];

        foreach (self::sectionsFor($mentorType) as $section) {
            foreach (array_keys($section['items']) as $key) {
                $normalized[$key] = $mentorType === 'school'
                    ? array_map('intval', array_values($scores[$key]))
                    : (int) $scores[$key];
            }
        }

        return $normalized;
    }

    public static function isComplete(string $mentorType, ?array $scores): bool
    {
        if ($scores === null) {
            return false;
        }

        foreach (self::sectionsFor($mentorType) as $section) {
            foreach (array_keys($section['items']) as $key) {
                $value = $scores[$key] ?? null;
                $complete = $mentorType === 'school'
                    ? is_array($value) && count($value) === self::EXAMINERS
                    : is_numeric($value);
                if (! $complete) {
                    return false;
                }
            }
        }

        return true;
    }

    public static function itemScore(array $scores, string $key): float
    {
        $value = $scores[$key];

        return is_array($value) ? array_sum($value) / count($value) : (float) $value;
    }

    public static function sectionAverage(array $scores, string $section): float
    {
        $keys = array_keys(self::SECTIONS[$section]['items']);

        return array_sum(array_map(fn (string $key): float => self::itemScore($scores, $key), $keys)) / count($keys);
    }

    public static function mentorScore(string $mentorType, array $scores): float
    {
        $sections = array_keys(self::sectionsFor($mentorType));

        return round(array_sum(array_map(fn (string $section): float => self::sectionAverage($scores, $section), $sections)) / count($sections), 2);
    }

    public static function finalScore(array $industryScores, array $schoolScores): float
    {
        $scores = $industryScores + $schoolScores;
        $sections = array_keys(self::SECTIONS);

        return round(array_sum(array_map(fn (string $section): float => self::sectionAverage($scores, $section), $sections)) / count($sections), 2);
    }

    public static function criteria(float $score): string
    {
        return match (true) {
            $score >= 90 => 'Sangat Baik',
            $score >= 80 => 'Baik',
            default => 'Cukup',
        };
    }

    public static function format(float $score): string
    {
        return rtrim(rtrim(number_format($score, 2, ',', ''), '0'), ',');
    }
}
