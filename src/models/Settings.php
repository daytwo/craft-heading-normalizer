<?php

namespace daytwo\headingstate\models;

use craft\base\Model;
use craft\helpers\App;

class Settings extends Model
{
    public string|bool|null $enforceSingleH1 = true;
    public string|bool|null $allowBacktracking = false;
    public string|bool|null $allowSkipping = false;
    public string|bool|null $normalizeResponse = false;
    public string|int|null $streamingNormalizeBytes = 500000;
    public string|int|null $maxNormalizeBytes = 2000000;
    public string|bool|null $logNormalization = false;

    public function getEnforceSingleH1Bool(): bool
    {
        $parsed = App::parseBooleanEnv($this->enforceSingleH1);

        return $parsed ?? false;
    }

    public function getAllowBacktrackingBool(): bool
    {
        $parsed = App::parseBooleanEnv($this->allowBacktracking);

        return $parsed ?? false;
    }

    public function getAllowSkippingBool(): bool
    {
        $parsed = App::parseBooleanEnv($this->allowSkipping);

        return $parsed ?? false;
    }

    public function getNormalizeResponseBool(): bool
    {
        $parsed = App::parseBooleanEnv($this->normalizeResponse);

        return $parsed ?? false;
    }

    public function getStreamingNormalizeBytes(): int
    {
        $parsed = App::parseEnv($this->streamingNormalizeBytes);
        if ($parsed === null || $parsed === '') {
            $parsed = $this->streamingNormalizeBytes;
        }

        $value = is_numeric($parsed) ? (int)$parsed : 0;

        return max(0, $value);
    }

    public function getMaxNormalizeBytes(): int
    {
        $parsed = App::parseEnv($this->maxNormalizeBytes);
        if ($parsed === null || $parsed === '') {
            $parsed = $this->maxNormalizeBytes;
        }

        $value = is_numeric($parsed) ? (int)$parsed : 0;

        return max(0, $value);
    }

    public function getLogNormalizationBool(): bool
    {
        $parsed = App::parseBooleanEnv($this->logNormalization);

        return $parsed ?? false;
    }

    public function rules(): array
    {
        return [
            [['enforceSingleH1', 'allowBacktracking', 'allowSkipping', 'normalizeResponse', 'logNormalization'], 'safe'],
            [['streamingNormalizeBytes', 'maxNormalizeBytes'], 'integer', 'min' => 0],
        ];
    }
}
