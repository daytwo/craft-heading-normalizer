<?php

namespace daytwo\headingstate\variables;

use daytwo\headingstate\HeadingState;
use Twig\Markup;

class HeadingStateVariable
{
    public function resolveHeading(mixed $preferred = null, bool $scoped = false): string
    {
        return HeadingState::getInstance()->headingState()->resolveHeading($preferred, $scoped);
    }

    public function resetHeadingSequence(mixed $startLevel = null): void
    {
        HeadingState::getInstance()->headingState()->resetHeadingSequence($startLevel);
    }

    public function pushHeadingState(): void
    {
        HeadingState::getInstance()->headingState()->pushHeadingState();
    }

    public function popHeadingState(): void
    {
        HeadingState::getInstance()->headingState()->popHeadingState();
    }

    public function resolveRichTextHeading(mixed $html): Markup
    {
        return HeadingState::getInstance()->headingState()->reviseRichTextHeadings($html);
    }
}
