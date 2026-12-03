<?php

namespace App\Support;

/**
 * Submission types for abstracts and the extra fields each one shows.
 *
 * Single source of truth for the participant form, server validation and
 * admin/reviewer/PDF/export output. Word limits are maximums.
 */
class AbstractSubmissionType
{
    public const CONCEPTUAL = 'conceptual';
    public const LITERATURE_REVIEW = 'literature_review';
    public const WORK_IN_PROGRESS = 'work_in_progress';
    public const FULL_PAPER = 'full_paper';

    public const TYPES = [
        self::CONCEPTUAL => 'Conceptual',
        self::LITERATURE_REVIEW => 'Literature Review',
        self::WORK_IN_PROGRESS => 'Work in Progress',
        self::FULL_PAPER => 'Full Paper',
    ];

    public const PAPERS_REVIEWED_MIN = 1;
    public const PAPERS_REVIEWED_MAX = 100;

    /** Types that ask for "Number of papers reviewed". */
    public const PAPERS_REVIEWED_TYPES = [
        self::LITERATURE_REVIEW,
        self::WORK_IN_PROGRESS,
        self::FULL_PAPER,
    ];

    /**
     * Type-specific long-text fields, in form order.
     * column => [label, [type => word limit]] (a type not listed hides the field).
     */
    public const TEXT_FIELDS = [
        'problem_statement' => [
            'label' => 'Problem Statement',
            'limits' => [self::WORK_IN_PROGRESS => 100, self::FULL_PAPER => 100],
        ],
        'hypothesis' => [
            'label' => 'Hypothesis',
            'limits' => [self::WORK_IN_PROGRESS => 100, self::FULL_PAPER => 100],
        ],
        'progress_till_now' => [
            'label' => 'Progress Till Now',
            'limits' => [self::WORK_IN_PROGRESS => 300],
        ],
        'methodology' => [
            'label' => 'Methodology',
            'limits' => [self::FULL_PAPER => 300],
        ],
        'experiments' => [
            'label' => 'Experiments',
            'limits' => [self::FULL_PAPER => 300],
        ],
        'results_analysis' => [
            'label' => 'Results and Analysis',
            'limits' => [self::FULL_PAPER => 500],
        ],
        'conclusions' => [
            'label' => 'Conclusions',
            'limits' => [self::FULL_PAPER => 200],
        ],
    ];

    public static function keys(): array
    {
        return array_keys(self::TYPES);
    }

    public static function label(?string $type): ?string
    {
        return self::TYPES[$type] ?? null;
    }

    public static function showsPapersReviewed(?string $type): bool
    {
        return in_array($type, self::PAPERS_REVIEWED_TYPES, true);
    }

    /**
     * Text fields visible for a type: column => [label, limit].
     *
     * @return array<string, array{label: string, limit: int}>
     */
    public static function textFieldsFor(?string $type): array
    {
        $fields = [];
        foreach (self::TEXT_FIELDS as $column => $field) {
            if (isset($field['limits'][$type])) {
                $fields[$column] = ['label' => $field['label'], 'limit' => $field['limits'][$type]];
            }
        }

        return $fields;
    }

    /**
     * Every type-specific column (text fields + papers_reviewed).
     */
    public static function typeSpecificColumns(): array
    {
        return array_merge(['papers_reviewed'], array_keys(self::TEXT_FIELDS));
    }

    /**
     * Same rule as the abstract body: words are runs of non-whitespace.
     */
    public static function countWords(?string $text): int
    {
        $normalized = trim(preg_replace('/\s+/u', ' ', (string) $text));
        if ($normalized === '') {
            return 0;
        }

        return count(preg_split('/\s+/u', $normalized, -1, PREG_SPLIT_NO_EMPTY));
    }
}
