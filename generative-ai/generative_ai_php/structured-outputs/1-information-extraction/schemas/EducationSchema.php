<?php
class EducationSchema
{
    public static function get(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'degree' => [
                    'type' => 'string'
                ],
                'university' => [
                    'type' => 'string'
                ]
            ],
            'required' => [
                'degree',
                'university'
            ],
            'additionalProperties' => false
        ];
    }
}