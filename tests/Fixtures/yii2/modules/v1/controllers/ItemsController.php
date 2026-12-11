<?php

namespace app\modules\v1\controllers;

use yii\base\Action;
use yii\web\Controller;

class ItemsController extends Controller
{
    public function actions(): array
    {
        return ['update' => UpdateAction::class];
    }

    /** @httpMethod head */
    public function actionStatus(): void {}

    /**
     * @httpMethod PATCH
     * @return?
     */
    public function actionBroken(): void {}

    /**
     * @alias /items/{id}
     * @httpMethod GET
     * @pathParam int $id
     * @queryParam string $filter
     * @headerParam string $trace name=X-Trace-Id
     * @cookieParam string $locale
     * @requestBody string required Item payload.
     */
    public function actionShow(): void {}

    /**
     * See the @httpMethod GET example in the documentation.
     * @requestBody string required Item payload.
     */
    public function actionInferred(): void {}

    /** @httpMethod POST */
    public function actionCreate(): void {}

    /** @httpMethod PUT */
    public function actionReplace(): void {}

    /** @httpMethod DELETE */
    public function actionRemove(): void {}

    /** @httpMethod OPTIONS */
    public function actionOptions(): void {}

    /** @httpMethod TRACE */
    public function actionTrace(): void {}

    /** @httpMethod */
    public function actionEmpty(array $payload): void {}

    /** @httpMethod CONNECT */
    public function actionUnknown(array $payload): void {}

    /**
     * @httpMethod GET
     * @httpMethod PUT
     */
    public function actionRepeated(array $payload): void {}
}

class UpdateAction extends Action
{
    /**
     * Update an item.
     * @httpMethod pAtCh
     * @requestBody string required Item payload.
     * @return bool
     */
    public function run(): bool
    {
        return true;
    }
}
