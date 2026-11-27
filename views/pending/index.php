<?php

use humhub\helpers\Html;
use humhub\modules\content\widgets\richtext\RichText;
use humhub\modules\post\models\Post;
use humhub\modules\premoderation\models\Pending;
use humhub\modules\space\models\Space;
use humhub\modules\user\widgets\Image as UserImage;
use humhub\widgets\bootstrap\LinkPager;
use yii\data\Pagination;

/* @var $this \humhub\components\View */
/* @var $space Space */
/* @var $items Pending[] */
/* @var $pagination Pagination */
?>
<div class="panel panel-default">
    <div class="panel-heading">
        <strong><?= Yii::t('PremoderationModule.base', 'Content to approve') ?></strong>
    </div>
    <div class="panel-body">
        <?php if (empty($items)): ?>
            <p class="text-body-secondary"><?= Yii::t('PremoderationModule.base', 'Nothing is waiting for approval.') ?></p>
        <?php endif; ?>

        <?php foreach ($items as $pending): ?>
            <?php
            $content = $pending->content;
            $model = $content->getModel();
            $author = $content->createdBy;
            ?>
            <div class="border rounded p-3 mb-3">
                <div class="d-flex align-items-center mb-2">
                    <?= UserImage::widget(['user' => $author, 'width' => 32, 'link' => true]) ?>
                    <div class="ms-2">
                        <strong><?= Html::encode($author->displayName) ?></strong><br>
                        <small class="text-body-secondary">
                            <?= Yii::t('PremoderationModule.base', 'Submitted on {date}', [
                                'date' => Yii::$app->formatter->asDatetime($pending->submitted_at, 'short'),
                            ]) ?>
                        </small>
                    </div>
                </div>

                <div class="mb-3">
                    <?php if ($model instanceof Post): ?>
                        <?= RichText::output($model->message) ?>
                    <?php else: ?>
                        <span class="badge text-bg-secondary"><?= Html::encode($model?->getContentName()) ?></span>
                        <?= Html::encode($model?->getContentDescription()) ?>
                    <?php endif; ?>
                </div>

                <div class="d-flex flex-wrap gap-2 align-items-start">
                    <?= Html::beginForm($space->createUrl('/premoderation/pending/approve', ['id' => $pending->id]), 'post') ?>
                    <?= Html::submitButton(Yii::t('PremoderationModule.base', 'Approve and publish'), ['class' => 'btn btn-success btn-sm']) ?>
                    <?= Html::endForm() ?>

                    <?= Html::a(Yii::t('PremoderationModule.base', 'Open / edit'), $content->getUrl(), ['class' => 'btn btn-secondary btn-sm']) ?>

                    <?= Html::beginForm($space->createUrl('/premoderation/pending/reject', ['id' => $pending->id]), 'post', ['class' => 'd-flex gap-2']) ?>
                    <?= Html::textInput('reason', '', [
                        'class' => 'form-control form-control-sm',
                        'maxlength' => 2000,
                        'placeholder' => Yii::t('PremoderationModule.base', 'Reason (optional)'),
                    ]) ?>
                    <?= Html::submitButton(Yii::t('PremoderationModule.base', 'Do not approve'), ['class' => 'btn btn-danger btn-sm']) ?>
                    <?= Html::endForm() ?>
                </div>
            </div>
        <?php endforeach; ?>

        <?= LinkPager::widget(['pagination' => $pagination]) ?>
    </div>
</div>
