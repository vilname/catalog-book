<?php

declare(strict_types=1);

namespace app\models;

use Yii;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * @property int $bookId
 * @property int $authorId
 *
 * @property Author $author
 * @property Book $book
 */
class BookAuthor extends ActiveRecord
{
    public static function tableName(): string
    {
        return '{{%book_author}}';
    }

    public function rules(): array
    {
        return [
            [['bookId', 'authorId'], 'required'],
            [['bookId', 'authorId'], 'integer'],
            [['bookId', 'authorId'], 'unique', 'targetAttribute' => ['book_id', 'author_id']],
        ];
    }

    public function attributeLabels(): array
    {
        return [
            'bookId' => 'Книга',
            'authorId' => 'Автор',
        ];
    }

    public function getAuthor(): ActiveQuery
    {
        return $this->hasOne(Author::class, ['id' => 'author_id']);
    }

    public function getBook(): ActiveQuery
    {
        return $this->hasOne(Book::class, ['id' => 'book_id']);
    }
}