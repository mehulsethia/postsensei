# Inbox

The Inbox brings comments, replies and mentions on your recent posts into one place, so you answer them without opening every network.

## Which networks

| Network | What comes in | Reply from the app |
| --- | --- | --- |
| Threads | Replies to your posts of the last 14 days | Yes |
| Instagram | Comments on your posts of the last 14 days | Yes |
| Facebook Pages | Comments on your Page posts of the last 14 days | Yes |
| Mastodon | Mentions, which include replies to you | Yes |
| Bluesky | Replies, mentions and quotes | Yes |
| X | Replies to your posts, when turned on | Yes |
| LinkedIn, TikTok, YouTube, Pinterest, Discord, Telegram | Not available: these networks do not let apps read comments | No |

Reading X costs money with every request, so X stays off unless whoever runs the app sets `INBOX_X_ENABLED=true`.

A channel connected before the Inbox existed has not granted access to comments. The Inbox lists it under **Not in the Inbox**: reconnect it and keep every permission checked.

## How it works

The Inbox checks every 15 minutes, or now with **Check now**. Each message shows who wrote it, the post it answers, and a guess at what it is:

- **Question**, **Complaint**, **Praise** or **Comment**, with a dot for positive, neutral or negative.

The guess comes from the message's words, so it sorts the list; read the message before you act on it.

## Replying

Open a message, write your answer and press **Send**, or **Send and resolve** to also move it to Resolved. The reply is published at once, in public, from the channel the message came to. Because of that, only workspace members who publish directly can reply; members who need approval can read the Inbox.

**Mark resolved** moves a message out of Open without replying; **Reopen** brings it back.

## With Claude

Ask Claude: "Draft replies to my open Inbox messages in my voice." Claude reads the messages and your Brand Brain and shows you the drafts. It only sends a reply you approved word for word.
