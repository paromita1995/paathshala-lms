<?php

namespace App\Enums;

enum LessonType: string
{
    case Video = 'video';
    case File = 'file';
    case Text = 'text';

    public function label(): string
    {
        return match ($this) {
            self::Video => 'Video / link',
            self::File => 'Download',
            self::Text => 'Text',
        };
    }
}
