<?php

namespace HuseyinFiliz\DiscussionBan;

use Flarum\Api\Context;
use Flarum\Api\Endpoint;
use Flarum\Api\Resource;
use Flarum\Api\Schema;
use Flarum\Api\Serializer;
use Flarum\Discussion\Discussion;
use Flarum\Extend;
use Flarum\Post\Event\Hidden;
use Flarum\Post\Event\Restored;
use Flarum\Post\Post;
use Flarum\Settings\SettingsRepositoryInterface;
use Flarum\Settings\SettingsValidator;
use Flarum\User\User;
use HuseyinFiliz\DiscussionBan\Access\DiscussionBanPolicy;
use HuseyinFiliz\DiscussionBan\Api\Resource\DiscussionBanResource;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\Validator;

use function Tobyz\JsonApiServer\json_api_response;

return [
    (new Extend\Frontend('forum'))
        ->js(__DIR__.'/js/dist/forum.js')
        ->css(__DIR__.'/less/forum.less'),

    (new Extend\Frontend('admin'))
        ->js(__DIR__.'/js/dist/admin.js')
        ->css(__DIR__.'/less/admin.less'),

    new Extend\Locales(__DIR__.'/locale'),

    (new Extend\Policy())
        ->modelPolicy(Discussion::class, DiscussionBanPolicy::class),

    (new Extend\ModelVisibility(Discussion::class))
        ->scope(function (User $actor, Builder $query) {
            $settings = resolve(SettingsRepositoryInterface::class);

            if (! $actor->id || ! $settings->get('huseyinfiliz-discussion-ban.hideDiscussionsFromBanned', true)) {
                return;
            }

            $query->whereNotIn('discussions.id', function ($sub) use ($actor) {
                $sub->select('discussion_id')
                    ->from('discussion_bans')
                    ->where('user_id', $actor->id)
                    ->whereNull('revoked_at');
            });
        }),

    (new Extend\Model(Post::class))
        ->cast('is_discussion_ban_hidden', 'boolean'),

    (new Extend\ApiResource(Resource\PostResource::class))
        ->fields(fn () => [
            Schema\Boolean::make('isDiscussionBanHidden')
                ->property('is_discussion_ban_hidden')
                ->visible(fn (Post $post, Context $context): bool => $post->hidden_at !== null
                    && ($context->getActor()->can('hide', $post) || $context->getActor()->can('banUsers', $post->discussion))),
        ]),

    (new Extend\Notification())
        ->type(Notification\DiscussionBannedBlueprint::class, ['alert'])
        ->type(Notification\DiscussionUnbannedBlueprint::class, ['alert']),

    (new Extend\Event())
        ->listen(Hidden::class, Listener\ClearBanHideProvenance::class)
        ->listen(Restored::class, Listener\ClearBanHideProvenance::class)
        ->listen(Event\Banned::class, Listener\SendNotificationWhenDiscussionBanChanged::class)
        ->listen(Event\Unbanned::class, Listener\SendNotificationWhenDiscussionBanChanged::class),

    new Extend\ApiResource(DiscussionBanResource::class),

    (new Extend\ApiResource(Resource\DiscussionResource::class))
        ->fields(fn () => [
            Schema\Boolean::make('canBanUsers')
                ->get(fn (Discussion $discussion, Context $context) => (bool) $context->getActor()->can('banUsers', $discussion)),

            Schema\Integer::make('discussionBansCount')
                ->visible(function (Discussion $discussion, Context $context) {
                    if (! $context->getActor()->can('banUsers', $discussion)) {
                        return false;
                    }

                    $routeParams = $context->request->getAttribute('routeParameters') ?? [];

                    return ! empty($routeParams['id']);
                })
                ->get(function (Discussion $discussion) {
                    return DiscussionBan::where('discussion_id', $discussion->id)
                        ->whereNull('revoked_at')
                        ->count();
                }),

            Schema\Arr::make('bannedUserMap')
                ->visible(function (Discussion $discussion, Context $context) {
                    if (! $context->getActor()->can('banUsers', $discussion)) {
                        return false;
                    }

                    $routeParams = $context->request->getAttribute('routeParameters') ?? [];

                    return ! empty($routeParams['id']);
                })
                ->get(function (Discussion $discussion) {
                    $bans = DiscussionBan::where('discussion_id', $discussion->id)
                        ->whereNull('revoked_at')
                        ->pluck('id', 'user_id');

                    $map = [];
                    foreach ($bans as $userId => $banId) {
                        $map[(string) $userId] = (int) $banId;
                    }

                    return $map;
                }),
        ]),

    (new Extend\ApiResource(Resource\UserResource::class))
        ->endpoints(fn () => [
            Endpoint\Endpoint::make('discussion-participants')
                ->authenticated()
                ->route('GET', '/discussion-participants/{discussionId}')
                ->action(function (Context $context) {
                    $actor = $context->getActor();

                    $discussionId = $context->request->getAttribute('routeParameters')['discussionId'];
                    $discussion = Discussion::whereVisibleTo($actor)->findOrFail($discussionId);

                    $actor->assertCan('banUsers', $discussion);

                    $q = $context->request->getQueryParams()['filter']['q'] ?? null;

                    $userIds = Post::where('discussion_id', $discussion->id)
                        ->whereVisibleTo($actor)
                        ->whereNotNull('user_id')
                        ->select('user_id');

                    $bannedUserIds = DiscussionBan::where('discussion_id', $discussion->id)
                        ->active()
                        ->select('user_id');

                    $query = User::whereIn('id', $userIds)
                        ->whereNotIn('id', $bannedUserIds)
                        ->where('id', '!=', $actor->id);

                    if ($q) {
                        $query->where('username', 'like', '%'.str_replace(['%', '_'], ['\%', '\_'], $q).'%');
                    }

                    return $query->orderBy('username')->limit(20)->get();
                })
                ->response(function (Context $context, $data) {
                    $serializer = new Serializer($context);
                    $userResource = $context->api->getResource('users');

                    foreach ($data as $model) {
                        $serializer->addPrimary($userResource, $model, []);
                    }

                    [$primary, $included] = $serializer->serialize();

                    $document = ['data' => $primary];
                    if (count($included)) {
                        $document['included'] = $included;
                    }

                    return json_api_response($document);
                }),
        ]),

    (new Extend\Conditional())
        ->whenExtensionEnabled('flarum-audit', fn () => [
            (new \Flarum\Audit\Extend\Audit())
                ->listen(
                    Event\Banned::class,
                    'discussion_ban.banned',
                    fn (Event\Banned $event) => [
                        'ban_id' => $event->ban->id,
                        'discussion_id' => $event->ban->discussion_id,
                        'user_id' => $event->ban->user_id,
                        'reason' => $event->ban->reason,
                    ]
                )
                ->listen(
                    Event\Unbanned::class,
                    'discussion_ban.unbanned',
                    fn (Event\Unbanned $event) => [
                        'ban_id' => $event->ban->id,
                        'discussion_id' => $event->ban->discussion_id,
                        'user_id' => $event->ban->user_id,
                    ]
                ),
        ]),

    (new Extend\Settings())
        ->default('huseyinfiliz-discussion-ban.showInDiscussionControls', true)
        ->serializeToForum('huseyinfiliz-discussion-ban.showInDiscussionControls', 'huseyinfiliz-discussion-ban.showInDiscussionControls', 'boolval')
        ->default('huseyinfiliz-discussion-ban.showInDiscussionSidebar', true)
        ->serializeToForum('huseyinfiliz-discussion-ban.showInDiscussionSidebar', 'huseyinfiliz-discussion-ban.showInDiscussionSidebar', 'boolval')
        ->default('huseyinfiliz-discussion-ban.showInPostControls', true)
        ->serializeToForum('huseyinfiliz-discussion-ban.showInPostControls', 'huseyinfiliz-discussion-ban.showInPostControls', 'boolval')
        ->default('huseyinfiliz-discussion-ban.hideDiscussionsFromBanned', true)
        ->default('huseyinfiliz-discussion-ban.hidePostsOnBan', true)
        ->serializeToForum('huseyinfiliz-discussion-ban.hidePostsOnBan', 'huseyinfiliz-discussion-ban.hidePostsOnBan', 'boolval')
        ->default('huseyinfiliz-discussion-ban.sendNotifications', false),

    (new Extend\Validator(SettingsValidator::class))
        ->configure(function ($flarumValidator, Validator $validator): void {
            $validator->addRules([
                'huseyinfiliz-discussion-ban\.showInDiscussionControls' => ['sometimes', 'boolean'],
                'huseyinfiliz-discussion-ban\.showInDiscussionSidebar' => ['sometimes', 'boolean'],
                'huseyinfiliz-discussion-ban\.showInPostControls' => ['sometimes', 'boolean'],
                'huseyinfiliz-discussion-ban\.hideDiscussionsFromBanned' => ['sometimes', 'boolean'],
                'huseyinfiliz-discussion-ban\.hidePostsOnBan' => ['sometimes', 'boolean'],
                'huseyinfiliz-discussion-ban\.sendNotifications' => ['sometimes', 'boolean'],
            ]);
        }),
];
