<?php

use humhub\components\Application;
use humhub\modules\content\models\Content;
use humhub\modules\content\services\ContentStateService;
use humhub\modules\premoderation\Events;
use humhub\modules\premoderation\Module;
use humhub\modules\space\widgets\Menu;

return [
    'id' => 'premoderation',
    'class' => Module::class,
    'namespace' => 'humhub\modules\premoderation',
    'events' => [
        // Badge « En attente de validation » à la place de « Brouillon »
        ['class' => Application::class, 'event' => Application::EVENT_BEFORE_REQUEST, 'callback' => [Events::class, 'onBeforeRequest']],
        // Interception de la publication : le contenu d'un non-modérateur passe en "brouillon" + file d'attente
        ['class' => Content::class, 'event' => Content::EVENT_BEFORE_INSERT, 'callback' => [Events::class, 'onContentBeforeSave']],
        ['class' => Content::class, 'event' => Content::EVENT_BEFORE_UPDATE, 'callback' => [Events::class, 'onContentBeforeSave']],
        ['class' => Content::class, 'event' => Content::EVENT_AFTER_INSERT, 'callback' => [Events::class, 'onContentAfterSave']],
        ['class' => Content::class, 'event' => Content::EVENT_AFTER_UPDATE, 'callback' => [Events::class, 'onContentAfterSave']],
        ['class' => Content::class, 'event' => Content::EVENT_STATE_CHANGED, 'callback' => [Events::class, 'onContentStateChanged']],
        // Empêche la programmation (publication différée par cron) qui contournerait la validation
        ['class' => ContentStateService::class, 'event' => ContentStateService::EVENT_INIT, 'callback' => [Events::class, 'onContentStateServiceInit']],
        // Entrée "Publications à valider" dans le menu des espaces (modérateurs uniquement)
        ['class' => Menu::class, 'event' => Menu::EVENT_INIT, 'callback' => [Events::class, 'onSpaceMenuInit']],
    ],
];
