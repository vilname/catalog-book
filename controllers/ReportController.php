<?php

declare(strict_types=1);

namespace app\controllers;

use Yii;
use app\models\Report;
use yii\web\Controller;

class ReportController extends Controller
{
    public function actionTopAuthors(): string
    {
        $model = new Report();

        if ($model->load(Yii::$app->request->get()) && $model->validate()) {
            $topAuthors = $model->getTopAuthors();
        } else {
            $model->year = (int)date('Y');
            $topAuthors = $model->getTopAuthors();
        }

        return $this->render('top-authors', [
            'model' => $model,
            'topAuthors' => $topAuthors,
        ]);
    }
}