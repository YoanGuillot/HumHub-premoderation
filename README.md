**English** · [Français](README.fr.md)
Developped by Communauté des Communes de la Haute-saintonge

# Pre-moderation for HumHub

> **Beta** — tested on HumHub 1.19 only. Feedback and pull requests are welcome.

A HumHub module that lets members **propose** content that stays invisible to everyone else
until a space moderator approves it. Think of it as a "submit for review" workflow for
**posts, calendar events and polls**.

## Why

By default, anyone allowed to create content in a space publishes instantly. In public
spaces (intranets, municipalities, associations…) you may want a human to check content
before it goes live — without taking away the members' ability to write it.

## Features

- **Held for approval**: content created by non-moderators is saved in a pending state
  (HumHub's *draft* state under the hood). Only the author and the space moderators can see it.
- **"Awaiting approval" badge** on pending content (and "Not approved" after a rejection).
- **Moderation queue** per space: menu entry *Content to approve (n)* with
  **Approve & publish**, **Open / edit** (fix the text before publishing) and
  **Reject** (optional reason).
- **Notifications** (bell + e-mail): moderators are notified of new submissions; the author is
  notified when the content is approved or rejected. Admins who are not moderators of the space are not spammed.
- **Author can fix and resubmit** after a rejection.
- **Per-space exemptions**: system administrators can exempt chosen spaces from moderation
  (*Administration → Modules → Pre-moderation → Configure*).
- Members cannot bypass the queue by self-publishing or by **scheduling** a post.
- Covers **Post**, **Calendar** (CalendarEntry) and **Polls** out of the box; extend the list in `Module::$moderatedModels`.
- Translations: English (source) and French.

## Who is a moderator?

Anyone with the *Manage content* permission in the space (space owner, admins, moderators)
and system administrators: their content is published directly.
New-submission notifications go to members with the **Moderator** role; if a space has none,
the space admin/owner is notified instead so nothing is ignored.

## Requirements

- HumHub **1.19** (other versions untested)
- Optional: Calendar and Polls modules (moderated only when installed)
- A working HumHub queue (cron `queue/run`) for notifications

## Installation

1. Download the repository (*Code → Download ZIP*, or `git clone`) and copy it into `protected/modules/`
   (or your custom modules directory). **The folder must be named exactly `premoderation`**: rename it
   (e.g. `HumHub-premoderation-main` → `premoderation`) before enabling the module.
   With git: `git clone https://github.com/YoanGuillot/HumHub-premoderation.git premoderation`
2. Enable it in *Administration → Modules*, or:
   `php protected/yii module/enable premoderation`
   (creates the `premoderation_pending` table).

On Docker, put it in the volume that is mounted as the custom modules directory and make sure the
files are readable by the web user (`www-data`).

To uninstall, disable the module; content still pending stays a draft of its author.

## Known limitations

- Editing already-published content is **not** moderated.
- Recurring calendar events are untested.
- Members can no longer schedule posts.
- Comments, files, tasks, etc. are not moderated.
- The approve/reject buttons were not exercised in a real browser session by the author's automated tests;
  please report any problem.
- With themes that use a horizontal space menu, the menu entry may be hidden; the queue is still reachable at
  `/s/<space-url>/premoderation/pending/index`.

## Tested with

HumHub 1.19.4/1.19.5, Calendar 1.9.9, Polls 1.5.2: pending state, invisibility to other members, blocked self-publishing,
approval, rejection, resubmission, notifications, exemptions, menu entry and queue rendering.

## License & author

© 2026 Yoan Guillot — released under the [GNU AGPL v3](LICENSE) (same as HumHub Community Edition).
