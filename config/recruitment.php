<?php

return [

    'institution' => 'Federal University of Health Sciences, Otukpo',

    'short_name' => 'FUHSO',

    'address' => 'P.M.B. 145, Otukpo, Benue State, Nigeria',

    'website' => 'https://fuhso.edu.ng',

    'contact_email' => env('RECRUITMENT_CONTACT_EMAIL', 'registrar@fuhso.edu.ng'),

    'max_document_kb' => 5120,

    'max_photo_kb' => 1024,

    'proctoring' => [
        'snapshot_interval_seconds' => 30,
        'snapshot_retention_days' => 90,
        'noise_threshold' => 0.06,
        'clip_seconds' => 8,
        'max_clips_per_attempt' => 30,
    ],

    'hero_slides' => [
        [
            'image' => 'images/campus/convocation-procession.jpg',
            'video' => null,
            'eyebrow' => 'Staff Recruitment',
            'heading' => 'Employment Opportunities',
            'text' => 'Applications are invited from suitably qualified candidates for academic, clinical and administrative positions.',
            'button' => 'View current vacancies',
            'link' => '#vacancies',
        ],
        [
            'image' => 'images/campus/laboratory-session.jpg',
            'video' => null,
            'eyebrow' => 'Academic and Clinical Positions',
            'heading' => 'Teaching, Research and Health Care',
            'text' => 'Read the requirements for each position carefully and apply online before the closing date.',
            'button' => 'How to apply',
            'link' => '#how-to-apply',
        ],
        [
            'image' => 'images/campus/graduands.jpg',
            'video' => null,
            'eyebrow' => 'Already Applied?',
            'heading' => 'Track Your Application',
            'text' => 'Use your application number and email address to see your current stage and every notice from the University.',
            'button' => 'Check application status',
            'link' => '/status',
        ],
    ],

];
