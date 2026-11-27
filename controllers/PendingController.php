<?php

namespace humhub\modules\premoderation\controllers;

use humhub\modules\content\components\ContentContainerController;
use humhub\modules\content\models\Content;
use humhub\modules\premoderation\models\Pending;
use humhub\modules\premoderation\services\ModerationService;
use humhub\modules\space\models\Space;
use Yii;
use yii\data\Pagination;
use yii\filters\VerbFilter;
use yii\web\ForbiddenHttpException;
use yii\web\NotFoundHttpException;

/**
 * File des publications à valider d'un espace (modérateurs uniquement).
 */
class PendingController extends ContentContainerController
{
    /**
     * @inheritdoc
     */
    public $validContentContainerClasses = [Space::class];

    /**
     * @inheritdoc
     */
    public $requireContainer = true;

    /**
     * @inheritdoc
     */
    public function behaviors()
    {
        return array_merge(parent::behaviors(), [
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => [
                    'approve' => ['post'],
                    'reject' => ['post'],
                ],
            ],
        ]);
    }

    /**
     * @inheritdoc
     */
    public function beforeAction($action)
    {
        if (!parent::beforeAction($action)) {
            return false;
        }

        if (Yii::$app->user->isGuest || !ModerationService::isModerator($this->contentContainer, Yii::$app->user->getIdentity())) {
            throw new ForbiddenHttpException(Yii::t('PremoderationModule.base', 'Only moderators can approve content.'));
        }

        return true;
    }

    public function actionIndex()
    {
        $query = ModerationService::findPendingQuery($this->contentContainer);
        $pagination = new Pagination(['totalCount' => (clone $query)->count(), 'pageSize' => 20]);
        $items = $query->offset($pagination->offset)->limit($pagination->limit)->all();

        return $this->render('index', [
            'space' => $this->contentContainer,
            'items' => $items,
            'pagination' => $pagination,
        ]);
    }

    public function actionApprove($id)
    {
        $pending = $this->findPending($id);

        if ($pending->content->getStateService()->publish()) {
            $this->view->success(Yii::t('PremoderationModule.base', 'The content has been approved and published.'));
        } else {
            $this->view->error(Yii::t('PremoderationModule.base', 'The content could not be published.'));
        }

        return $this->redirect($this->contentContainer->createUrl('/premoderation/pending/index'));
    }

    public function actionReject($id)
    {
        $pending = $this->findPending($id);
        $reason = Yii::$app->request->post('reason');

        if (ModerationService::reject($pending, Yii::$app->user->getIdentity(), is_string($reason) ? $reason : null)) {
            $this->view->success(Yii::t('PremoderationModule.base', 'The content was not approved. The author has been notified and can edit it.'));
        } else {
            $this->view->error(Yii::t('PremoderationModule.base', 'The decision could not be saved.'));
        }

        return $this->redirect($this->contentContainer->createUrl('/premoderation/pending/index'));
    }

    private function findPending($id): Pending
    {
        $pending = Pending::find()
            ->innerJoinWith('content')
            ->where([
                'premoderation_pending.id' => (int)$id,
                'premoderation_pending.status' => Pending::STATUS_PENDING,
                'content.contentcontainer_id' => $this->contentContainer->contentcontainer_id,
                'content.state' => Content::STATE_DRAFT,
            ])
            ->one();

        if ($pending === null) {
            throw new NotFoundHttpException();
        }

        return $pending;
    }
}
