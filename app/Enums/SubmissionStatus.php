<?php

namespace App\Enums;

enum SubmissionStatus: string
{
    case Pending      = 'pending';
    case Running      = 'running';
    case Accepted     = 'accepted';
    case WrongAnswer  = 'wrong_answer';
    case CompileError = 'compile_error';
    case RuntimeError = 'runtime_error';
    case Tle          = 'tle';
    case Mle          = 'mle';

    public function label(): string
    {
        return match ($this) {
            self::Pending      => 'Pending',
            self::Running      => 'Running',
            self::Accepted     => 'Accepted',
            self::WrongAnswer  => 'Wrong Answer',
            self::CompileError => 'Compile Error',
            self::RuntimeError => 'Runtime Error',
            self::Tle          => 'Time Limit Exceeded',
            self::Mle          => 'Memory Limit Exceeded',
        };
    }

    /**
     * Terminal states — grading is finished, no further transitions expected.
     */
    public function isFinal(): bool
    {
        return ! in_array($this, [self::Pending, self::Running], true);
    }

    /**
     * True only for the single passing verdict.
     */
    public function isPassing(): bool
    {
        return $this === self::Accepted;
    }
}
