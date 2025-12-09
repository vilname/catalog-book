<?php

declare(strict_types=1);

namespace app\models;

use yii\data\ActiveDataProvider;

class AuthorSearch extends Author
{
    public ?int $booksCount;

    public function rules(): array
    {
        return [
            [['id', 'booksCount'], 'integer'],
            [['fullName'], 'safe'],
        ];
    }

    public function attributeLabels(): array
    {
        return array_merge(parent::attributeLabels(), [
            'booksCount' => 'Количество книг',
        ]);
    }

    public function search(array $params): ActiveDataProvider
    {
        $query = Author::find()
            ->select([
                'author.*',
                'COUNT(book_author.book_id) as books_count'
            ])
            ->leftJoin('{{%book_author}}', '{{%author}}.id = {{%book_author}}.author_id')
            ->groupBy('{{%author}}.id');

        $dataProvider = new ActiveDataProvider([
            'query' => $query,
            'sort' => [
                'defaultOrder' => ['full_name' => SORT_ASC],
                'attributes' => [
                    'id',
                    'full_name',
                    'books_count' => [
                        'asc' => ['books_count' => SORT_ASC],
                        'desc' => ['books_count' => SORT_DESC],
                        'default' => SORT_DESC,
                        'label' => 'Количество книг',
                    ],
                    'created_at',
                ],
            ],
            'pagination' => [
                'pageSize' => 20,
            ],
        ]);

        $this->load($params);

        if (!$this->validate()) {
            return $dataProvider;
        }

        // grid filtering conditions
        $query->andFilterWhere([
            '{{%author}}.id' => $this->id,
        ]);

        $query->andFilterWhere(['like', 'full_name', $this->fullName]);

        // Фильтрация по количеству книг
        if ($this->booksCount !== null && $this->booksCount !== '') {
            $query->andHaving(['books_count' => $this->booksCount]);
        }

        return $dataProvider;
    }
}