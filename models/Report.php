<?php

declare(strict_types=1);

namespace app\models;

use yii\base\Model;
use yii\db\Query;

class Report extends Model
{
    public int $year;

    public function rules(): array
    {
        return [
            [['year'], 'required'],
            [['year'], 'integer', 'min' => 1000, 'max' => date('Y')],
        ];
    }

    public function attributeLabels(): array
    {
        return [
            'year' => 'Год',
        ];
    }

    public function getTopAuthors(): array
    {
        if (!$this->validate()) {
            return [];
        }

        $query = new Query();
        $results = $query
            ->select([
                'a.full_name',
                'COUNT(ba.book_id) as book_count'
            ])
            ->from(['a' => Author::tableName()])
            ->innerJoin(['ba' => BookAuthor::tableName()], 'a.id = ba.author_id')
            ->innerJoin(['b' => Book::tableName()], 'ba.book_id = b.id')
            ->where(['b.year' => $this->year])
            ->groupBy(['a.id', 'a.full_name'])
            ->orderBy(['book_count' => SORT_DESC])
            ->limit(10)
            ->all();

        return $results;
    }
}