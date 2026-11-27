<?php

use humhub\modules\premoderation\models\ConfigForm;
use humhub\modules\space\widgets\SpacePickerField;
use humhub\widgets\form\ActiveForm;
use humhub\widgets\bootstrap\Button;

/* @var $this \humhub\components\View */
/* @var $model ConfigForm */
?>
<div class="panel panel-default">
    <div class="panel-heading">
        <strong><?= Yii::t('PremoderationModule.base', 'Content moderation') ?></strong>
    </div>
    <div class="panel-body">
        <p class="text-body-secondary">
            <?= Yii::t('PremoderationModule.base', 'Content created by members is approved by a moderator before publication, in all spaces except the ones listed below.') ?>
        </p>

        <?php $form = ActiveForm::begin(['acknowledge' => true]); ?>

        <?= SpacePickerField::widget([
            'form' => $form,
            'model' => $model,
            'attribute' => 'exemptSpaceGuids',
            'selection' => $model->getExemptSpaces(),
        ]) ?>

        <?= Button::save()->submit() ?>

        <?php ActiveForm::end(); ?>
    </div>
</div>
