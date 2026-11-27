<?php

namespace humhub\modules\premoderation\widgets;

use humhub\modules\content\models\Content;
use humhub\modules\content\widgets\StateBadge;
use humhub\modules\premoderation\models\Pending;
use humhub\widgets\bootstrap\Badge;
use Yii;

/**
 * Remplace le badge « Brouillon » par « En attente de validation » (ou « Non validé »)
 * pour les contenus gérés par la pré-modération.
 */
class PendingStateBadge extends StateBadge
{
    /**
     * @var array<int, int|null> statut de modération par id de contenu (évite des requêtes répétées)
     */
    private static array $statusCache = [];

    public function run()
    {
        if ($this->getState() === Content::STATE_DRAFT) {
            $status = $this->getModerationStatus((int)$this->model->content->id);

            if ($status === Pending::STATUS_PENDING) {
                return Badge::warning(Yii::t('PremoderationModule.base', 'Awaiting approval'))->cssClass('badge-state-pending');
            }

            if ($status === Pending::STATUS_REJECTED) {
                return Badge::danger(Yii::t('PremoderationModule.base', 'Not approved'))->cssClass('badge-state-rejected');
            }
        }

        return parent::run();
    }

    private function getModerationStatus(int $contentId): ?int
    {
        if (!array_key_exists($contentId, self::$statusCache)) {
            $status = Pending::find()->select('status')->where(['content_id' => $contentId])->scalar();
            self::$statusCache[$contentId] = $status === false || $status === null ? null : (int)$status;
        }

        return self::$statusCache[$contentId];
    }
}
