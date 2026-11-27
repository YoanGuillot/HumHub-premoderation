<?php

namespace humhub\modules\premoderation\controllers;

use humhub\modules\admin\components\Controller;
use humhub\modules\premoderation\models\ConfigForm;
use Yii;

/**
 * Configuration (administrateurs système) : espaces exemptés de la pré-modération.
 */
class AdminController extends Controller
{
    public function actionIndex()
    {
        $model = new ConfigForm();

        if ($model->load(Yii::$app->request->post()) && $model->save()) {
            $this->view->saved();
            return $this->refresh();
        }

        return $this->render('index', ['model' => $model]);
    }
}
