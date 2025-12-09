<?php

use yii\db\Migration;

class m251209_125634_create_content extends Migration
{
    public function safeUp()
    {
        $this->batchInsert('{{%author}}', ['full_name'], [
            ['Лев Толстой'],
            ['Фёдор Достоевский'],
            ['Антон Чехов'],
        ]);

        // Вставка тестовых книг
        $this->batchInsert('{{%book}}', ['title', 'year', 'description', 'isbn'], [
            ['Кника 1', 1869, 'Название кники 1', '978-5-389-00001-1'],
            ['Кника 2', 1866, 'Название кники 2', '978-5-389-00002-2'],
            ['Кника 3', 1877, 'Название кники 3', '978-5-389-00003-3']
        ]);

        // Связи книг с авторами
        $this->batchInsert('{{%book_author}}', ['bookId', 'authorId'], [
            [1, 1], [2, 2], [3, 1]
        ]);
    }

    public function safeDown()
    {
        $this->delete('{{%book_author}}');
        $this->delete('{{%book}}');
        $this->delete('{{%author}}');
    }
}
