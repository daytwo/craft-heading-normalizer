<?php

namespace daytwo\headingstate;

use Craft;
use craft\base\Plugin;
use craft\ckeditor\Plugin as CkeditorPlugin;
use craft\events\RegisterTemplateRootsEvent;
use craft\web\Response;
use craft\web\View;
use craft\web\twig\variables\CraftVariable;
use daytwo\headingstate\models\Settings;
use daytwo\headingstate\services\HeadingStateService;
use daytwo\headingstate\twig\HeadingStateTwigExtension;
use daytwo\headingstate\variables\HeadingStateVariable;
use modules\daytwo\ckeditor\assets\ExclusiveStyleGroupAsset;
use yii\base\Event;

class HeadingState extends Plugin
{
    public static HeadingState $plugin;

    public bool $hasCpSettings = true;

    public function init(): void
    {
        parent::init();
        self::$plugin = $this;

        $this->setComponents([
            'headingState' => HeadingStateService::class,
        ]);

        try {
            CkeditorPlugin::registerCkeditorPackage(ExclusiveStyleGroupAsset::class);
        } catch (\Throwable) {
            // Ignore CKEditor package registration failures.
        }

        Event::on(CraftVariable::class, CraftVariable::EVENT_INIT, function (Event $event): void {
            $variable = $event->sender;
            $variable->set('headingState', HeadingStateVariable::class);
        });

        try {
            Craft::$app->getView()->registerTwigExtension(new HeadingStateTwigExtension());
        } catch (\Throwable) {
            // Ignore Twig extension registration failures.
        }

        Event::on(View::class, View::EVENT_REGISTER_CP_TEMPLATE_ROOTS, function (RegisterTemplateRootsEvent $event): void {
            $event->roots['heading-normalizer'] = __DIR__ . '/templates';
        });

        if ($this->getSettings()->getNormalizeResponseBool()) {
            Event::on(Response::class, Response::EVENT_AFTER_PREPARE, function (Event $event): void {
                $response = $event->sender;
                if (!$response instanceof Response) {
                    return;
                }

                $request = Craft::$app->getRequest();
                if ($request->getIsConsoleRequest() || !$request->getIsSiteRequest()) {
                    return;
                }

                if (!$request->getIsGet() || $request->getIsPreview()) {
                    return;
                }

                if ($response->getStatusCode() !== 200 || $response->isRedirection) {
                    return;
                }

                $contentTypeHeader = $response->getHeaders()->get('Content-Type');
                if ($contentTypeHeader && stripos($contentTypeHeader, 'text/html') === false) {
                    return;
                }

                $content = $response->content ?? $response->data;
                if (!is_string($content) || $content === '') {
                    return;
                }

                $normalized = $this->headingState()->normalizeHtmlDocument($content);
                if ($normalized !== $content) {
                    $response->content = $normalized;
                }
            });
        }
    }

    public function headingState(): HeadingStateService
    {
        return $this->get('headingState');
    }

    protected function createSettingsModel(): Settings
    {
        return new Settings();
    }

    protected function settingsHtml(): ?string
    {
        return Craft::$app->getView()->renderTemplate('heading-normalizer/_settings.twig', [
            'plugin' => $this,
            'settings' => $this->getSettings(),
        ]);
    }
}
