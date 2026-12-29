import type Discussion from 'flarum/common/models/Discussion';
/** Refresh server-owned moderation state instead of guessing which posts changed. */
export default function refreshDiscussionPosts(discussion: Discussion, userId: string): Promise<void>;
