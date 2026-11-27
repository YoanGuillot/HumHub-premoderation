<?php

namespace humhub\modules\premoderation;

use humhub\components\Module as BaseModule;
use humhub\modules\calendar\models\CalendarEntry;
use humhub\modules\polls\models\Poll;
use humhub\modules\post\models\Post;
use humhub\modules\space\models\Space;
use Yii;
use yii\helpers\Url;

/**
 * Pré-modération : les publications des non-modérateurs sont mises en attente de validation.
 */
class Module extends BaseModule
{
    /**
     * @inheritdoc
     */
    public $resourcesPath = 'resources';

    /**
     * @inheritdoc
     */
    public $controllerNamespace = 'humhub\modules\premoderation\controllers';

    /**
     * Types de contenu soumis à validation (classes de modèles).
     * Peut être surchargé dans protected/config/common.php :
     * 'modules' => ['premoderation' => ['moderatedModels' => [Post::class]]]
     *
     * @var string[]
     */
    public array $moderatedModels = [Post::class, CalendarEntry::class, Poll::class];

    /**
     * @inheritdoc
     */
    public function getConfigUrl()
    {
        return Url::to(['/premoderation/admin/index']);
    }

    /**
     * @return string[] GUID des espaces exemptés de la pré-modération (réglage administrateur)
     */
    public function getExemptSpaceGuids(): array
    {
        $guids = $this->settings->getSerialized('exemptSpaceGuids');

        return is_array($guids) ? $guids : [];
    }

    public function isSpaceExempt(Space $space): bool
    {
        return in_array($space->guid, $this->getExemptSpaceGuids(), true);
    }

    /**
     * @inheritdoc
     */
    public function getName()
    {
        return Yii::t('PremoderationModule.base', 'Pre-moderation');
    }

    /**
     * @inheritdoc
     */
    public function getDescription()
    {
        return Yii::t('PremoderationModule.base', 'Posts, events and polls created by members must be approved by a space moderator before they are published.');
    }
}
