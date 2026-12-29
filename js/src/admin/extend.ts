import Extend from 'flarum/common/extenders';
import app from 'flarum/admin/app';
import commonExtend from '../common/extend';

export default [
  ...commonExtend,

  new Extend.Admin()
    .tab(
      () => ({
        id: 'general',
        label: app.translator.trans('huseyinfiliz-discussion-ban.admin.settings.tabs.general'),
        icon: 'fas fa-sliders-h',
      }),
      20
    )
    .section(
      () => ({
        id: 'controls',
        tab: 'general',
        label: app.translator.trans('huseyinfiliz-discussion-ban.admin.settings.controls_section_title'),
        description: app.translator.trans('huseyinfiliz-discussion-ban.admin.settings.controls_section_description'),
        icon: 'fas fa-sliders-h',
      }),
      20
    )
    .section(
      () => ({
        id: 'behavior',
        tab: 'general',
        label: app.translator.trans('huseyinfiliz-discussion-ban.admin.settings.behavior_section_title'),
        description: app.translator.trans('huseyinfiliz-discussion-ban.admin.settings.behavior_section_description'),
        icon: 'fas fa-user-slash',
      }),
      10
    )
    .permission(
      () => ({
        icon: 'fas fa-ban',
        label: app.translator.trans('huseyinfiliz-discussion-ban.admin.permissions.ban_users_label'),
        permission: 'discussion.banUsers',
      }),
      'moderate',
      20
    )
    .setting(
      () => ({
        setting: 'huseyinfiliz-discussion-ban.showInDiscussionControls',
        section: 'controls',
        type: 'boolean',
        default: '1',
        label: app.translator.trans('huseyinfiliz-discussion-ban.admin.settings.show_in_discussion_controls'),
        help: app.translator.trans('huseyinfiliz-discussion-ban.admin.settings.show_in_discussion_controls_help'),
      }),
      30
    )
    .setting(
      () => ({
        setting: 'huseyinfiliz-discussion-ban.showInDiscussionSidebar',
        section: 'controls',
        type: 'boolean',
        default: '1',
        label: app.translator.trans('huseyinfiliz-discussion-ban.admin.settings.show_in_discussion_sidebar'),
        help: app.translator.trans('huseyinfiliz-discussion-ban.admin.settings.show_in_discussion_sidebar_help'),
      }),
      20
    )
    .setting(
      () => ({
        setting: 'huseyinfiliz-discussion-ban.showInPostControls',
        section: 'controls',
        type: 'boolean',
        default: '1',
        label: app.translator.trans('huseyinfiliz-discussion-ban.admin.settings.show_in_post_controls'),
        help: app.translator.trans('huseyinfiliz-discussion-ban.admin.settings.show_in_post_controls_help'),
      }),
      10
    )
    .setting(
      () => ({
        setting: 'huseyinfiliz-discussion-ban.hideDiscussionsFromBanned',
        section: 'behavior',
        type: 'boolean',
        default: '1',
        label: app.translator.trans('huseyinfiliz-discussion-ban.admin.settings.hide_discussions_from_banned'),
        help: app.translator.trans('huseyinfiliz-discussion-ban.admin.settings.hide_discussions_from_banned_help'),
      }),
      30
    )
    .setting(
      () => ({
        setting: 'huseyinfiliz-discussion-ban.hidePostsOnBan',
        section: 'behavior',
        type: 'boolean',
        default: '1',
        label: app.translator.trans('huseyinfiliz-discussion-ban.admin.settings.hide_posts_on_ban'),
        help: app.translator.trans('huseyinfiliz-discussion-ban.admin.settings.hide_posts_on_ban_help'),
      }),
      20
    )
    .setting(
      () => ({
        setting: 'huseyinfiliz-discussion-ban.sendNotifications',
        section: 'behavior',
        type: 'boolean',
        default: '0',
        label: app.translator.trans('huseyinfiliz-discussion-ban.admin.settings.send_notifications'),
        help: app.translator.trans('huseyinfiliz-discussion-ban.admin.settings.send_notifications_help'),
      }),
      10
    ),
];
