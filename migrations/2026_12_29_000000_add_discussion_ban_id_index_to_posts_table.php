<?php

/*
 * This file is part of huseyinfiliz/discussion-ban.
 *
 * Copyright (c) 2026 Hüseyin Filiz.
 *
 * For the full copyright and license information, please view the LICENSE.md
 * file that was distributed with this source code.
 */

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Schema\Builder;

return [
    'up' => function (Builder $schema): void {
        $schema->table('posts', function (Blueprint $table): void {
            $table->index('discussion_ban_id');
        });
    },

    'down' => function (Builder $schema): void {
        $schema->table('posts', function (Blueprint $table): void {
            $table->dropIndex(['discussion_ban_id']);
        });
    },
];
