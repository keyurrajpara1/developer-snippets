<?php
require_once __DIR__ . '/EducationSchema.php';
class CandidateInfoSchema
{
    public static function get(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'name' => [
                    'type' => 'string'
                ],
                'email' => [
                    'type' => 'string'
                ],
                'experience' => [
                    'type' => 'string'
                ],
                'skills' => [
                    'type' => 'array',
                    'items' => [
                        'type' => 'string'
                    ]
                ],
                'education' => EducationSchema::get()
            ],
            'required' => [
                'name',
                'email',
                'experience',
                'skills',
                'education'
            ],
            'additionalProperties' => false
        ];
    }
}