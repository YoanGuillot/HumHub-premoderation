<?php

namespace humhub\modules\premoderation\models;

use humhub\modules\space\models\Space;
use Yii;
use yii\base\Model;

/**
 * Configuration du module : espaces exemptés de la pré-modération.
 */
class ConfigForm extends Model
{
    /**
     * @var string[] GUID des espaces exemptés
     */
    public $exemptSpaceGuids = [];

    public function init()
    {
        parent::init();
        $this->exemptSpaceGuids = Yii::$app->getModule('premoderation')->getExemptSpaceGuids();
    }

    public function rules()
    {
        return [
            [['exemptSpaceGuids'], 'safe'],
        ];
    }

    public function attributeLabels()
    {
        return [
            'exemptSpaceGuids' => Yii::t('PremoderationModule.base', 'Spaces exempt from moderation'),
        ];
    }

    public function attributeHints()
    {
        return [
            'exemptSpaceGuids' => Yii::t('PremoderationModule.base', 'In these spaces, members publish directly. Everywhere else, their content must be approved by a moderator.'),
        ];
    }

    /**
     * @return Space[] espaces actuellement exemptés (pour le sélecteur)
     */
    public function getExemptSpaces(): array
    {
        $guids = array_filter((array)$this->exemptSpaceGuids);

        return $guids === [] ? [] : Space::findAll(['guid' => $guids]);
    }

    public function save(): bool
    {
        if (!$this->validate()) {
            return false;
        }

        $guids = array_values(array_unique(array_filter((array)$this->exemptSpaceGuids, 'is_string')));
        Yii::$app->getModule('premoderation')->settings->setSerialized('exemptSpaceGuids', $guids);

        return true;
    }
}
