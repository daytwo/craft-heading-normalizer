<?php

namespace daytwo\headingstate\twig;

use daytwo\headingstate\HeadingState;
use Twig\Extension\AbstractExtension;
use Twig\Markup;
use Twig\TwigFunction;

class HeadingStateTwigExtension extends AbstractExtension
{
    public function getFunctions(): array
    {
        return [
            new TwigFunction('resolveHeading', [$this, 'resolveHeading']),
            new TwigFunction('resetHeadingSequence', [$this, 'resetHeadingSequence']),
            new TwigFunction('pushHeadingState', [$this, 'pushHeadingState']),
            new TwigFunction('popHeadingState', [$this, 'popHeadingState']),
            new TwigFunction('resolveRichTextHeading', [$this, 'resolveRichTextHeading']),
        ];
    }

    public function resolveHeading(mixed $preferred = null, bool $scoped = false): string
    {
        return HeadingState::getInstance()->headingState()->resolveHeading($preferred, $scoped);
    }

    public function resetHeadingSequence(mixed $startLevel = null): string
    {
        HeadingState::getInstance()->headingState()->resetHeadingSequence($startLevel);

        return '';
    }

    public function pushHeadingState(): string
    {
        HeadingState::getInstance()->headingState()->pushHeadingState();

        return '';
    }

    public function popHeadingState(): string
    {
        HeadingState::getInstance()->headingState()->popHeadingState();

        return '';
    }

    public function resolveRichTextHeading(mixed $html): Markup
    {
        return HeadingState::getInstance()->headingState()->reviseRichTextHeadings($html);
    }
}
