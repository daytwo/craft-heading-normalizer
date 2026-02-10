<?php

namespace daytwo\headingstate\services;

use Craft;
use craft\base\Component;
use craft\helpers\Template;
use daytwo\headingstate\HeadingState;
use Twig\Markup;

class HeadingStateService extends Component
{
    private int $lastLevel = 0;
    private bool $h1Used = false;
    private array $stack = [];

    public function resolveHeading(mixed $preferred = null, bool $scoped = false): string
    {
        $lastLevel = $this->lastLevel;
        $h1Used = $this->h1Used;

        $requested = $this->normalizePreferred($preferred, $lastLevel);
        [$actual, $nextH1Used] = $this->resolveHeadingLevel($requested, $lastLevel, $h1Used);

        if (!$scoped) {
            $this->lastLevel = $actual;
            $this->h1Used = $nextH1Used;
        }

        return 'h' . $actual;
    }

    public function resetHeadingSequence(mixed $startLevel = null): void
    {
        $initial = $this->normalizeStartLevel($startLevel);

        $this->lastLevel = $initial;
        $this->h1Used = $initial === 1;
        $this->stack = [];
    }

    public function pushHeadingState(): void
    {
        $this->stack[] = [
            'level' => $this->lastLevel,
            'h1' => $this->h1Used,
        ];
    }

    public function popHeadingState(): void
    {
        if (!$this->stack) {
            $this->lastLevel = 0;
            $this->h1Used = false;
            return;
        }

        $snapshot = array_pop($this->stack);
        $this->lastLevel = (int)($snapshot['level'] ?? 0);
        $this->h1Used = (bool)($snapshot['h1'] ?? false);
    }

    public function reviseRichTextHeadings(mixed $html): Markup
    {
        if ($html === null || $html === '') {
            return Template::raw('');
        }

        if ($html instanceof Markup) {
            $html = (string)$html;
        }

        if (!is_string($html) || !$this->containsHeadingTag($html)) {
            return Template::raw((string)$html);
        }

        $currentLevel = $this->lastLevel;
        $h1Used = $this->h1Used;

        [$output, $lastActual, $nextH1Used] = $this->normalizeHtmlFragment($html, $currentLevel, $h1Used);

        if ($lastActual !== null) {
            $this->lastLevel = $lastActual;
            $this->h1Used = $nextH1Used;
        }

        return Template::raw($output);
    }

    public function normalizeHtmlDocument(string $html): string
    {
        if ($html === '' || !$this->containsHeadingTag($html)) {
            return $html;
        }

        $settings = HeadingState::getInstance()->getSettings();
        $maxBytes = $settings->getMaxNormalizeBytes();
        $length = strlen($html);
        $logNormalization = $settings->getLogNormalizationBool();

        if ($maxBytes > 0 && $length > $maxBytes) {
            if ($logNormalization) {
                Craft::info(sprintf('Heading normalization skipped (size %d bytes exceeds %d).', $length, $maxBytes), 'heading-normalizer');
            }
            return $html;
        }

        $streamingBytes = $settings->getStreamingNormalizeBytes();
        if ($streamingBytes > 0 && $length > $streamingBytes) {
            if ($logNormalization) {
                Craft::info(sprintf('Heading normalization using streaming parser (size %d bytes exceeds %d).', $length, $streamingBytes), 'heading-normalizer');
            }
            return $this->normalizeHtmlDocumentStreaming($html);
        }

        $hasBodyTag = (bool)preg_match('/<body\b[^>]*>/i', $html);

        $dom = new \DOMDocument('1.0', 'UTF-8');
        $previousLibXml = libxml_use_internal_errors(true);

        try {
            $loaded = $dom->loadHTML('<?xml encoding="UTF-8"?>' . $html);
            if (!$loaded) {
                return $html;
            }

            $xpath = new \DOMXPath($dom);
            $headings = $xpath->query('//body//h1|//body//h2|//body//h3|//body//h4|//body//h5|//body//h6');

            if ($headings === false) {
                return $html;
            }

            $currentLevel = 0;
            $h1Used = false;

            foreach ($headings as $node) {
                if (!$node instanceof \DOMElement) {
                    continue;
                }

                $requested = (int)substr(strtolower($node->tagName), 1);
                if ($requested < 1 || $requested > 6) {
                    $requested = 6;
                }

                [$actual, $h1Used] = $this->resolveHeadingLevel($requested, $currentLevel, $h1Used);

                if ($actual !== $requested) {
                    $dom->renameNode($node, null, 'h' . $actual);
                }

                $currentLevel = $actual;
            }

            $body = $dom->getElementsByTagName('body')->item(0);
            if ($hasBodyTag && $body instanceof \DOMElement) {
                $bodyInnerHtml = '';
                foreach ($body->childNodes as $child) {
                    $bodyInnerHtml .= $dom->saveHTML($child);
                }

                $updated = preg_replace('/(<body\b[^>]*>)(.*?)(<\/body>)/is', '$1' . $bodyInnerHtml . '$3', $html, 1);
                if (is_string($updated) && $updated !== '') {
                    return $updated;
                }
            }

            return $dom->saveHTML();
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previousLibXml);
        }
    }

    private function normalizeHtmlDocumentStreaming(string $html): string
    {
        $currentLevel = 0;
        $h1Used = false;
        $stack = [];

        $pattern = '/<\s*(\/?)\s*h([1-6])\b([^>]*?)(\/?)>/i';

        $output = preg_replace_callback($pattern, function (array $matches) use (&$currentLevel, &$h1Used, &$stack): string {
            $isClosing = $matches[1] === '/';

            if ($isClosing) {
                $actual = array_pop($stack);
                if (!is_int($actual)) {
                    return $matches[0];
                }

                return '</h' . $actual . '>';
            }

            $requested = (int)$matches[2];
            $attributes = $matches[3] ?? '';
            $selfClosing = ($matches[4] ?? '') === '/';

            [$actual, $h1Used] = $this->resolveHeadingLevel($requested, $currentLevel, $h1Used);
            $currentLevel = $actual;

            if (!$selfClosing) {
                $stack[] = $actual;
            }

            $suffix = $selfClosing ? '/' : '';

            return '<h' . $actual . $attributes . $suffix . '>';
        }, $html);

        return $output ?? $html;
    }

    private function normalizeHtmlFragment(string $html, int $currentLevel, bool $h1Used): array
    {
        $wrapper = '<div>' . $html . '</div>';

        $dom = new \DOMDocument('1.0', 'UTF-8');
        $previousLibXml = libxml_use_internal_errors(true);

        try {
            $dom->loadHTML('<?xml encoding="UTF-8"?>' . $wrapper, LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
            $root = $dom->documentElement;

            $xpath = new \DOMXPath($dom);
            $headings = $xpath->query('.//h1|.//h2|.//h3|.//h4|.//h5|.//h6');

            $lastActual = null;

            if ($headings !== false) {
                foreach ($headings as $node) {
                    if (!$node instanceof \DOMElement) {
                        continue;
                    }

                    $requested = (int)substr(strtolower($node->tagName), 1);
                    if ($requested < 1 || $requested > 6) {
                        $requested = 6;
                    }

                    [$actual, $h1Used] = $this->resolveHeadingLevel($requested, $currentLevel, $h1Used);

                    if ($actual !== $requested) {
                        $dom->renameNode($node, null, 'h' . $actual);
                    }

                    $currentLevel = $actual;
                    $lastActual = $actual;
                }
            }

            $output = '';
            if ($root !== null) {
                foreach ($root->childNodes as $child) {
                    $output .= $dom->saveHTML($child);
                }
            }

            return [$output, $lastActual, $h1Used];
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previousLibXml);
        }
    }

    private function normalizePreferred(mixed $preferred, int $lastLevel): int
    {
        if ($preferred === null || $preferred === '') {
            $requested = $lastLevel + 1;
        } elseif (is_string($preferred)) {
            $normalised = strtolower(trim($preferred));
            if (str_starts_with($normalised, 'h')) {
                $normalised = substr($normalised, 1);
            }
            if (ctype_digit($normalised)) {
                $requested = (int)$normalised;
            } else {
                $requested = $lastLevel + 1;
            }
        } elseif (is_numeric($preferred)) {
            $requested = (int)$preferred;
        } else {
            $requested = $lastLevel + 1;
        }

        return $this->clampHeadingLevel($requested);
    }

    private function normalizeStartLevel(mixed $startLevel): int
    {
        if ($startLevel === null || $startLevel === '') {
            return 0;
        }

        if (is_numeric($startLevel)) {
            return $this->clampHeadingLevel((int)$startLevel);
        }

        if (is_string($startLevel)) {
            $candidate = strtolower(trim($startLevel));
            if (str_starts_with($candidate, 'h')) {
                $candidate = substr($candidate, 1);
            }
            if (ctype_digit($candidate)) {
                return $this->clampHeadingLevel((int)$candidate);
            }
        }

        return 0;
    }

    private function resolveHeadingLevel(int $requested, int $lastLevel, bool $h1Seen): array
    {
        $settings = HeadingState::getInstance()->getSettings();
        $enforceSingleH1 = $settings->getEnforceSingleH1Bool();
        $allowBacktracking = $settings->getAllowBacktrackingBool();
        $allowSkipping = $settings->getAllowSkippingBool();

        $requested = $this->clampHeadingLevel($requested);

        if ($enforceSingleH1 && $requested === 1 && $h1Seen) {
            $requested = $lastLevel >= 1 ? $lastLevel + 1 : 2;
        }

        if ($lastLevel === 0) {
            $actual = $requested;
        } else {
            if (!$allowBacktracking && $requested <= $lastLevel) {
                $actual = $lastLevel;
            } else {
                $actual = $requested;
            }

            if (!$allowSkipping && $actual > $lastLevel + 1) {
                $actual = $lastLevel + 1;
            }
        }

        $actual = $this->clampHeadingLevel($actual);

        if ($actual === 1) {
            $h1Seen = true;
        }

        return [$actual, $h1Seen];
    }

    private function clampHeadingLevel(int $level): int
    {
        if ($level < 1) {
            return 1;
        }

        if ($level > 6) {
            return 6;
        }

        return $level;
    }

    private function containsHeadingTag(string $html): bool
    {
        return (bool)preg_match('/<h[1-6]\b/i', $html);
    }
}
