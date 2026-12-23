<?php

namespace App\Support;

/** percent is null when a course has no published lessons: "nothing to do yet" is neither 0% nor 100%. */
final readonly class Progress
{
    public ?int $percent;

    public function __construct(public int $completed, public int $published)
    {
        // floor, so that 100% is shown only when every published lesson is done.
        $this->percent = $published > 0 ? (int) floor($completed * 100 / $published) : null;
    }

    /** @return array{completed_lessons: int, published_lessons: int, percent: int|null} */
    public function toArray(): array
    {
        return ['completed_lessons' => $this->completed, 'published_lessons' => $this->published, 'percent' => $this->percent];
    }
}
