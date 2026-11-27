<?php

namespace humhub\modules\premoderation\notifications;

use humhub\modules\notification\components\NotificationCategory;
use Yii;

class PremoderationCategory extends NotificationCategory
{
    /**
     * @inheritdoc
     */
    public $id = 'premoderation';

    /**
     * @inheritdoc
     */
    public function getTitle()
    {
        return Yii::t('PremoderationModule.notification', 'Content moderation');
    }

    /**
     * @inheritdoc
     */
    public function getDescription()
    {
        return Yii::t('PremoderationModule.notification', 'Receive notifications about content waiting for approval and the decisions taken on your content.');
    }
}
