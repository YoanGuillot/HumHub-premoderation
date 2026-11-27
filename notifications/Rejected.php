<?php

namespace humhub\modules\premoderation\notifications;

use humhub\helpers\Html;
use humhub\modules\notification\components\BaseNotification;
use humhub\modules\premoderation\models\Pending;
use Yii;

/**
 * Envoyée à l'auteur : sa publication n'a pas été validée (elle reste en brouillon, modifiable).
 */
class Rejected extends BaseNotification
{
    /**
     * @inheritdoc
     */
    public $moduleId = 'premoderation';

    /**
     * @inheritdoc
     */
    public $viewName = 'default';

    /**
     * @inheritdoc
     */
    public function category()
    {
        return new PremoderationCategory();
    }

    /**
     * @inheritdoc
     */
    public function html()
    {
        $space = $this->getSpace();

        $text = Yii::t('PremoderationModule.notification', '{displayName} did not approve your content in the space {spaceName}. It stays a draft: you can edit it and submit it again.', [
            'displayName' => Html::tag('strong', Html::encode($this->originator?->displayName)),
            'spaceName' => Html::tag('strong', Html::encode($space?->displayName)),
        ]);

        $pending = $this->source?->content
            ? Pending::findOne(['content_id' => $this->source->content->id])
            : null;

        if ($pending !== null && !empty($pending->reason)) {
            $text .= ' ' . Yii::t('PremoderationModule.notification', 'Reason: {reason}', [
                'reason' => Html::encode($pending->reason),
            ]);
        }

        return $text;
    }

    /**
     * @inheritdoc
     */
    public function getMailSubject()
    {
        return strip_tags($this->html());
    }
}
