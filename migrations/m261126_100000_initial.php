<?php

use yii\db\Migration;

class m261126_100000_initial extends Migration
{
    public function safeUp()
    {
        $this->createTable('{{%premoderation_pending}}', [
            'id' => $this->primaryKey(),
            'content_id' => $this->integer()->notNull(),
            'status' => $this->tinyInteger()->notNull()->defaultValue(0),
            'reason' => $this->text()->null(),
            'submitted_at' => $this->dateTime()->notNull(),
            'decided_at' => $this->dateTime()->null(),
            'decided_by' => $this->integer()->null(),
        ]);

        $this->createIndex('idx-premoderation_pending-content_id', '{{%premoderation_pending}}', 'content_id', true);
        $this->createIndex('idx-premoderation_pending-status', '{{%premoderation_pending}}', 'status');
        $this->addForeignKey(
            'fk-premoderation_pending-content_id',
            '{{%premoderation_pending}}',
            'content_id',
            '{{%content}}',
            'id',
            'CASCADE',
            'CASCADE',
        );
    }

    public function safeDown()
    {
        $this->dropTable('{{%premoderation_pending}}');
    }
}
