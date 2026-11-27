<?php

namespace humhub\modules\premoderation\notifications;

use humhub\helpers\Html;
use humhub\modules\notification\components\BaseNotification;
use Yii;
use yii\helpers\Url;

/**
 * Envoyée aux modérateurs : une publication attend leur validation.
 */
class NewPending extends BaseNotification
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
    public function getUrl()
    {
        $space = $this->getSpace();

        return $space ? Url::to($space->createUrl('/premoderation/pending/index'), true) : parent::getUrl();
    }

    /**
     * @inheritdoc
     */
    public function html()
    {
        $space = $this->getSpace();

        return Yii::t('PremoderationModule.notification', '{displayName} submitted content for approval in the space {spaceName}.', [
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
