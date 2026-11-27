<?php

namespace humhub\modules\premoderation;

use humhub\helpers\ControllerHelper;
use humhub\modules\content\events\ContentStateEvent;
use humhub\modules\content\models\Content;
use humhub\modules\content\services\ContentStateService;
use humhub\modules\premoderation\services\ModerationService;
use humhub\modules\space\models\Space;
use humhub\modules\space\widgets\Menu;
use humhub\modules\ui\menu\MenuLink;
use Yii;
use yii\base\Event;
use yii\base\ModelEvent;
use yii\web\Application as WebApplication;

class Events
{
    public static function onBeforeRequest()
    {
        Yii::$container->set(\humhub\modules\content\widgets\StateBadge::class, \humhub\modules\premoderation\widgets\PendingStateBadge::class);
    }

    /**
     * Avant INSERT / UPDATE d'un Content : bascule en brouillon si un non-modérateur publie.
     */
    public static function onContentBeforeSave(ModelEvent $event)
    {
        /** @var Content $content */
        $content = $event->sender;
        ModerationService::interceptPublication($content);
    }

    public static function onContentAfterSave(Event $event)
    {
        /** @var Content $content */
        $content = $event->sender;
        ModerationService::registerSubmission($content);
    }

    public static function onContentStateChanged(ContentStateEvent $event)
    {
        if ((int)$event->newState === Content::STATE_PUBLISHED) {
            ModerationService::markApproved($event->content);
        }
    }

    /**
     * Un non-modérateur ne peut pas programmer une publication (elle partirait sans validation).
     */
    public static function onContentStateServiceInit(Event $event)
    {
        /** @var ContentStateService $service */
        $service = $event->sender;
        if (isset($service->content) && ModerationService::requiresModeration($service->content)) {
            $service->denyState(Content::STATE_SCHEDULED);
        }
    }

    public static function onSpaceMenuInit(Event $event)
    {
        if (!Yii::$app instanceof WebApplication || Yii::$app->user->isGuest) {
            return;
        }

        /** @var Menu $menu */
        $menu = $event->sender;
        $space = $menu->space ?? null;
        if (!$space instanceof Space || !ModerationService::isModerator($space, Yii::$app->user->getIdentity())) {
            return;
        }

        $count = (int)ModerationService::findPendingQuery($space)->count();
        /** @var Module $module */
        $module = Yii::$app->getModule('premoderation');
        if ($count === 0 && $module->isSpaceExempt($space)) {
            // Espace exempté et rien en attente : pas d'entrée de menu
            return;
        }
        $label = Yii::t('PremoderationModule.base', 'Content to approve');
        if ($count > 0) {
            $label .= ' (' . $count . ')';
        }

        $menu->addEntry(new MenuLink([
            'label' => $label,
            'url' => $space->createUrl('/premoderation/pending/index'),
            'icon' => 'check-circle',
            'sortOrder' => 150,
            'isActive' => ControllerHelper::isActivePath('premoderation', 'pending'),
        ]));
    }
}
