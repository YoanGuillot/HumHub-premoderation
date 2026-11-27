<?php

namespace humhub\modules\premoderation\models;

use humhub\components\ActiveRecord;
use humhub\modules\content\models\Content;
use humhub\modules\user\models\User;

/**
 * Suivi d'une publication soumise à validation.
 *
 * @property int $id
 * @property int $content_id
 * @property int $status
 * @property string|null $reason
 * @property string $submitted_at
 * @property string|null $decided_at
 * @property int|null $decided_by
 *
 * @property-read Content|null $content
 */
class Pending extends ActiveRecord
{
    public const STATUS_PENDING = 0;
    public const STATUS_APPROVED = 1;
    public const STATUS_REJECTED = 2;

    public static function tableName()
    {
        return 'premoderation_pending';
    }

    public function rules()
    {
        return [
            [['content_id', 'status'], 'integer'],
            [['reason'], 'string', 'max' => 2000],
        ];
    }

    public function getContent()
    {
        return $this->hasOne(Content::class, ['id' => 'content_id']);
    }

    public function getDecider()
    {
        return $this->hasOne(User::class, ['id' => 'decided_by']);
    }
}
