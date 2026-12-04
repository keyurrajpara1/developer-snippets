<?php
class TicketClassificationSchema
{
    public static function get(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'category' => [
                    'type' => 'string',
                    'enum' => [
                        'billing',
                        'technical',
                        'general'
                    ]
                ]
            ],
            'required' => [
                'category'
            ],
            'additionalProperties' => false
        ];
    }
}