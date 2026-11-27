<?php

namespace humhub\modules\premoderation\notifications;

use humhub\helpers\Html;
use humhub\modules\notification\components\BaseNotification;
use Yii;

/**
 * Envoyée à l'auteur : sa publication a été validée et publiée.
 */
class Approved extends BaseNotification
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

        return Yii::t('PremoderationModule.notification', '{displayName} approved your content in the space {spaceName}. It is now published.', [
            'displayName' => Html::tag('strong', Html::encode($this->originator?->displayName)),
            'spaceName' => Html::tag('strong', Html::encode($space?->displayName)),
        ]);
    }

    /**
     * @inheritdoc
     */
    public function getMailSubject()
    {
        return strip_tags($this->html());
    }
}
