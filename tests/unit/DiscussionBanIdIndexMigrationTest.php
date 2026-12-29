<?php

/*
 * This file is part of huseyinfiliz/discussion-ban.
 *
 * Copyright (c) 2026 Hüseyin Filiz.
 *
 * For the full copyright and license information, please view the LICENSE.md
 * file that was distributed with this source code.
 */

namespace HuseyinFiliz\DiscussionBan\Tests\unit;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\SQLiteConnection;
use PHPUnit\Framework\TestCase;

class DiscussionBanIdIndexMigrationTest extends TestCase
{
    public function test_adds_and_drops_discussion_ban_id_index_without_altering_rows(): void
    {
        $db = new SQLiteConnection(new \PDO('sqlite::memory:'), ':memory:', 'migration_');
        $schema = $db->getSchemaBuilder();
        $schema->create('posts', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('discussion_ban_id')->nullable();
        });
        $db->table('posts')->insert([
            ['id' => 1, 'discussion_ban_id' => 42],
            ['id' => 2, 'discussion_ban_id' => null],
        ]);
        $before = $db->table('posts')->orderBy('id')->get(['id', 'discussion_ban_id'])->toArray();

        $migration = require __DIR__.'/../../migrations/2026_12_29_000000_add_discussion_ban_id_index_to_posts_table.php';
        $migration['up']($schema);

        $this->assertTrue($schema->hasIndex('posts', ['discussion_ban_id']));
        $this->assertEquals($before, $db->table('posts')->orderBy('id')->get(['id', 'discussion_ban_id'])->toArray());

        $migration['down']($schema);

        $this->assertFalse($schema->hasIndex('posts', ['discussion_ban_id']));
        $this->assertEquals($before, $db->table('posts')->orderBy('id')->get(['id', 'discussion_ban_id'])->toArray());
    }
}
