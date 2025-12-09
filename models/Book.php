<?php

declare(strict_types=1);

namespace app\models;

use app\services\SmsService;
use Yii;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;
use yii\web\UploadedFile;
use yii\helpers\FileHelper;

/**
 * @property int $id
 * @property string $title
 * @property int $year
 * @property string|null $description
 * @property string|null $isbn
 * @property string|null $coverImage
 * @property string $createdAt
 * @property string $updatedAt
 *
 * @property Author[] $authors
 */
class Book extends ActiveRecord
{
    public UploadedFile $coverImageFile;

    public array $authorIds = [];

    public static function tableName(): string
    {
        return '{{%book}}';
    }

    public function rules(): array
    {
        return [
            [['title', 'year'], 'required'],
            [['year'], 'integer', 'min' => 1000, 'max' => date('Y')],
            [['description'], 'string'],
            [['title'], 'string', 'max' => 255],
            [['isbn'], 'string', 'max' => 20],
            [['isbn'], 'unique'],
            [['coverImage'], 'string', 'max' => 255],
            [['authorIds'], 'safe'],
            [['coverImageFile'], 'file', 'skipOnEmpty' => true, 'extensions' => 'png, jpg, jpeg, gif'],
        ];
    }

    public function attributeLabels(): array
    {
        return [
            'id' => 'ID',
            'title' => 'Название',
            'year' => 'Год издания',
            'description' => 'Описание',
            'isbn' => 'ISBN',
            'coverImage' => 'Обложка',
            'coverImageFile' => 'Файл обложки',
            'authorIds' => 'Авторы',
            'createdAt' => 'Создано',
            'updatedAt' => 'Обновлено',
        ];
    }

    public function getAuthors(): ActiveQuery
    {
        return $this->hasMany(Author::class, ['id' => 'authorId'])
            ->viaTable('{{%book_author}}', ['bookId' => 'id']);
    }

    public function getBookAuthors(): ActiveQuery
    {
        return $this->hasMany(BookAuthor::class, ['bookId' => 'id']);
    }

    public function beforeSave($insert): bool
    {
        if (parent::beforeSave($insert)) {
            // Загрузка изображения
            if ($this->coverImageFile) {
                $uploadPath = Yii::getAlias('@webroot/uploads/covers/');
                FileHelper::createDirectory($uploadPath);

                $fileName = uniqid() . '.' . $this->coverImageFile->extension;
                $filePath = $uploadPath . $fileName;

                if ($this->coverImageFile->saveAs($filePath)) {
                    // Удаление старого изображения
                    if (!$insert && $this->coverImage) {
                        $oldFile = Yii::getAlias('@webroot') . $this->coverImage;
                        if (file_exists($oldFile)) {
                            unlink($oldFile);
                        }
                    }

                    $this->coverImage = '/uploads/covers/' . $fileName;
                }
            }

            return true;
        }
        return false;
    }

    public function afterSave($insert, $changedAttributes): void
    {
        parent::afterSave($insert, $changedAttributes);

        // Сохранение связей с авторами
        if (!$insert) {
            BookAuthor::deleteAll(['bookId' => $this->id]);
        }

        if (!empty($this->authorIds)) {
            foreach ($this->authorIds as $authorId) {
                $bookAuthor = new BookAuthor();
                $bookAuthor->bookId = $this->id;
                $bookAuthor->authorId = $authorId;
                $bookAuthor->save();
            }

            if (!$insert) {
                $this->notifySubscribers();
            }
        }
    }

    public function afterFind(): void
    {
        parent::afterFind();
        $this->authorIds = $this->getAuthors()->select('id')->column();
    }


    protected function notifySubscribers(): void
    {
        $this->sendSmsNotifications();
    }

    protected function sendSmsNotifications(): void
    {
        try {
            $smsService = new SmsService();

            foreach ($this->authors as $author) {
                foreach ($author->subscriptions as $subscription) {
                    try {
                        $smsService->sendNewBookNotification(
                            $subscription->phone,
                            $this->title,
                            $author->fullName
                        );

                        Yii::info("SMS отправлено для {$subscription->phone}: " .
                            "Новая книга '{$this->title}' автора {$author->fullName}",
                            'subscription');
                    } catch (\Exception $e) {
                        Yii::error("Ошибка отправки SMS для {$subscription->phone}: " .
                            $e->getMessage(), 'subscription');
                    }
                }
            }
        } catch (\Exception $e) {
            Yii::error("Ошибка в отправке SMS уведомлений: " . $e->getMessage(), 'subscription');
        }
    }
}