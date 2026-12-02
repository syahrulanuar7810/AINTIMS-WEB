<?php

namespace App\Constants;

/**
 * TrainingTaxonomy
 *
 * Official TND Classification, Types, Form Codes, and Assessment Rules.
 * Source: Training & Development (TND) Official Training Document Matrix.
 */
class TrainingTaxonomy
{
    // Categories
    public const CATEGORY_INTERNAL = 'INTERNAL';
    public const CATEGORY_EXTERNAL = 'EXTERNAL';

    // Training Types
    public const TYPE_OJT            = 'OJT';
    public const TYPE_GENERAL_F2F    = 'GENERAL_F2F';
    public const TYPE_GENERAL_AINEDU = 'GENERAL_AINEDU';
    public const TYPE_BRIEFING       = 'BRIEFING';
    public const TYPE_INHOUSE_EXT    = 'INHOUSE_EXT';
    public const TYPE_PUBLIC         = 'PUBLIC';
    public const TYPE_WEBINAR        = 'WEBINAR';

    // Delivery Modes
    public const DELIVERY_WORKPLACE = 'WORKPLACE';
    public const DELIVERY_CLASSROOM = 'CLASSROOM';
    public const DELIVERY_AINEDU    = 'AINEDU';
    public const DELIVERY_ONLINE    = 'ONLINE';
    public const DELIVERY_EXTERNAL  = 'EXTERNAL_VENUE';

    // Official TND Form Identifiers
    public const FORM_FY002 = 'F-Y-002'; // Training Attendance Record (Group)
    public const FORM_FY016 = 'F-Y-016'; // On Job Training Record (Individual)
    public const FORM_FY004 = 'F-Y-004'; // Borang Penilaian Latihan (Face-to-Face Evaluation)
    public const FORM_FY033 = 'F-Y-033'; // Borang Penilaian e-Latihan (AINEdu Evaluation)
    public const FORM_FY020 = 'F-Y-020'; // Training Effectiveness Evaluation (TEE - within 6 months)

    /**
     * Complete training type definitions.
     */
    public static function all(): array
    {
        return [
            self::TYPE_OJT => [
                'code'           => self::TYPE_OJT,
                'category'       => self::CATEGORY_INTERNAL,
                'name'           => 'On the Job Training (OJT)',
                'delivery'       => 'Workplace (Based on OJT List)',
                'default_mode'   => self::DELIVERY_WORKPLACE,
                'description'    => 'Training conducted at workplace related to job description based on OJT list.',
                'requires_ojt'   => true,
                'requires_tee'   => false,
                'trainer_type'   => 'IN',
                'evaluation'     => [
                    'practical_test' => 'optional',
                    'paper_test'     => 'optional',
                    'job_observation'=> 'mandatory',
                ],
            ],
            self::TYPE_GENERAL_F2F => [
                'code'           => self::TYPE_GENERAL_F2F,
                'category'       => self::CATEGORY_INTERNAL,
                'name'           => 'General Training (Face to face)',
                'delivery'       => 'Classroom / Physical Session',
                'default_mode'   => self::DELIVERY_CLASSROOM,
                'description'    => 'Training conducted physically & tracked through AINEdu system.',
                'requires_ojt'   => false,
                'requires_tee'   => true,
                'trainer_type'   => 'IN',
                'evaluation'     => [
                    'evaluation_form'=> self::FORM_FY004,
                    'quiz_or_test'   => 'mandatory',
                    'training_summary'=> 'mandatory',
                    'tee_f_y_020'    => 'mandatory_6_months',
                ],
            ],
            self::TYPE_GENERAL_AINEDU => [
                'code'           => self::TYPE_GENERAL_AINEDU,
                'category'       => self::CATEGORY_INTERNAL,
                'name'           => 'General Training (AINEdu e-Learning)',
                'delivery'       => 'AINEdu Online System',
                'default_mode'   => self::DELIVERY_AINEDU,
                'description'    => 'Training completed independently through the AINEdu e-Learning system.',
                'requires_ojt'   => false,
                'requires_tee'   => true,
                'trainer_type'   => 'IN',
                'evaluation'     => [
                    'evaluation_form'=> self::FORM_FY033,
                    'certificate'    => 'mandatory',
                    'tee_f_y_020'    => 'mandatory_6_months',
                ],
            ],
            self::TYPE_BRIEFING => [
                'code'           => self::TYPE_BRIEFING,
                'category'       => self::CATEGORY_INTERNAL,
                'name'           => 'Briefing Session',
                'delivery'       => 'Workplace / Briefing Room',
                'default_mode'   => self::DELIVERY_WORKPLACE,
                'description'    => 'A session to explain work processes, forms, checklists, documents, procedures or system functions not covered in the OJT List.',
                'requires_ojt'   => false,
                'requires_tee'   => false,
                'trainer_type'   => 'IN',
                'evaluation'     => [
                    'topic_docs'     => 'mandatory',
                    'job_observation'=> 'mandatory',
                ],
            ],
            self::TYPE_INHOUSE_EXT => [
                'code'           => self::TYPE_INHOUSE_EXT,
                'category'       => self::CATEGORY_EXTERNAL,
                'name'           => 'In-house with External Trainer',
                'delivery'       => 'Company Premises / Face to face or Online',
                'default_mode'   => self::DELIVERY_CLASSROOM,
                'description'    => 'Training conducted at company premises by an external trainer to meet specific training needs.',
                'requires_ojt'   => false,
                'requires_tee'   => true,
                'trainer_type'   => 'EXI',
                'evaluation'     => [
                    'certificate'     => 'mandatory',
                    'tee_f_y_020'     => 'mandatory_6_months',
                ],
            ],
            self::TYPE_PUBLIC => [
                'code'           => self::TYPE_PUBLIC,
                'category'       => self::CATEGORY_EXTERNAL,
                'name'           => 'Public (External course)',
                'delivery'       => 'External Provider Venue / Online',
                'default_mode'   => self::DELIVERY_EXTERNAL,
                'description'    => 'Training conducted by an external training provider and attended by employees from different organizations.',
                'requires_ojt'   => false,
                'requires_tee'   => true,
                'trainer_type'   => 'EX',
                'evaluation'     => [
                    'certificate'     => 'mandatory',
                    'tee_f_y_020'     => 'mandatory_6_months',
                ],
            ],
            self::TYPE_WEBINAR => [
                'code'           => self::TYPE_WEBINAR,
                'category'       => self::CATEGORY_EXTERNAL,
                'name'           => 'Free online training / Webinar',
                'delivery'       => 'Online / External Platform',
                'default_mode'   => self::DELIVERY_ONLINE,
                'description'    => 'Online training or knowledge-sharing sessions provided free of charge by external platforms or providers.',
                'requires_ojt'   => false,
                'requires_tee'   => false,
                'trainer_type'   => 'EX',
                'evaluation'     => [
                    'attendance'     => self::FORM_FY002,
                    'certificate'    => 'optional',
                    'slides'         => 'optional',
                    'screenshots'    => 'mandatory',
                ],
            ],
        ];
    }

    /**
     * Check if a training type strictly requires TEE (F-Y-020).
     */
    public static function requiresTee(?string $type): bool
    {
        $normalized = self::normalize($type);
        $defs = self::all();
        return isset($defs[$normalized]) && $defs[$normalized]['requires_tee'];
    }

    /**
     * Determine attendance form code (F-Y-016 Individual vs F-Y-002 Group).
     */
    public static function getAttendanceFormCode(?string $type, int $pax = 1): string
    {
        $normalized = self::normalize($type);
        if (($normalized === self::TYPE_OJT || $normalized === self::TYPE_BRIEFING) && $pax === 1) {
            return self::FORM_FY016; // Individual
        }
        return self::FORM_FY002; // Group
    }

    /**
     * Resolve legacy code mappings (e.g. historical 'INTERNAL' -> 'GENERAL_F2F', 'EXTERNAL' -> 'PUBLIC').
     */
    public static function normalize(?string $type): string
    {
        $val = strtoupper(trim((string)$type));
        return match ($val) {
            'OJT' => self::TYPE_OJT,
            'GENERAL', 'INTERNAL', 'GENERAL_F2F' => self::TYPE_GENERAL_F2F,
            'AINEDU', 'GENERAL_AINEDU' => self::TYPE_GENERAL_AINEDU,
            'BRIEFING' => self::TYPE_BRIEFING,
            'INHOUSE_EXT', 'EXI', 'INHOUSE WITH EXTERNAL TRAINER', 'IN-HOUSE WITH EXTERNAL TRAINER' => self::TYPE_INHOUSE_EXT,
            'PUBLIC', 'EXTERNAL', 'TEE' => self::TYPE_PUBLIC,
            'WEBINAR', 'FREE_ONLINE' => self::TYPE_WEBINAR,
            default => $val ?: self::TYPE_OJT,
        };
    }

    /**
     * Map a training type to the corresponding HG08 flow tab:
     * - 'OJT'          => OJT, BRIEFING
     * - 'NORMAL'       => GENERAL_F2F, GENERAL_AINEDU
     * - 'INHOUSE_EXT'  => INHOUSE_EXT
     * - 'EXTERNAL_TEE' => PUBLIC, WEBINAR
     */
    public static function getFlowForType(?string $type): string
    {
        $normalized = self::normalize($type);
        return match ($normalized) {
            self::TYPE_OJT, self::TYPE_BRIEFING => 'OJT',
            self::TYPE_GENERAL_F2F => 'NORMAL',
            self::TYPE_INHOUSE_EXT => 'INHOUSE_EXT',
            self::TYPE_PUBLIC, self::TYPE_WEBINAR, self::TYPE_GENERAL_AINEDU => 'EXTERNAL_TEE',
            default => 'NORMAL',
        };
    }

    /**
     * Derive official TND taxonomy attributes from legacy record fields.
     */
    public static function deriveFromLegacy(
        ?string $trainerType = null,
        ?string $ojtNo = null,
        ?string $title = null,
        ?string $teeStatus = null
    ): array {
        $tt = strtoupper(trim((string)$trainerType));
        $ojt = strtoupper(trim((string)$ojtNo));
        $hasRealOjt = !empty($ojt) && !in_array($ojt, ['-', 'N/A', 'NA', 'NONE', 'NULL', 'NOT APPLICABLE']) && !str_starts_with($ojt, 'TR');
        $isExi = ($tt === 'EXI' || str_contains($tt, 'EXI') || str_contains($tt, 'IN-HOUSE') || str_contains($tt, 'IN HOUSE'));
        $isExt = ($tt === 'EX' || $tt === 'EXTERNAL' || str_contains($tt, 'EXT'));
        $titleUpper = strtoupper(trim((string)$title));

        if ($isExi) {
            $type = self::TYPE_INHOUSE_EXT;
        } elseif ($hasRealOjt || str_starts_with($ojt, 'OJT-')) {
            $type = self::TYPE_OJT;
        } elseif (str_contains($titleUpper, 'BRIEFING')) {
            $type = self::TYPE_BRIEFING;
        } elseif (str_contains($titleUpper, 'WEBINAR') || str_contains($titleUpper, 'FREE ONLINE')) {
            $type = self::TYPE_WEBINAR;
        } elseif (str_contains($titleUpper, 'AINEDU') || str_contains($titleUpper, 'E-LEARNING')) {
            $type = self::TYPE_GENERAL_AINEDU;
        } elseif ($isExt) {
            $type = self::TYPE_PUBLIC;
        } else {
            $type = self::TYPE_GENERAL_F2F;
        }

        $all = self::all();
        $def = $all[$type];

        return [
            'type'          => $type,
            'category'      => $def['category'],
            'delivery_mode' => $def['default_mode'],
            'form_code'     => self::getAttendanceFormCode($type),
            'flow'          => self::getFlowForType($type),
        ];
    }

    /**
     * Get display label for select options.
     */
    public static function getSelectOptions(): array
    {
        $options = [];
        foreach (self::all() as $code => $def) {
            $options[$code] = "{$def['category']} — {$def['name']}";
        }
        return $options;
    }
}

