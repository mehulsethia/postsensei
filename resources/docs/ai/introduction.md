# Claude and MCP

PostSensei works with your own Claude subscription. Claude does the writing; the app gives Claude your Brand Brain, the rules of each network, and the tools to save drafts and carousels. Your Claude plan covers the AI: the app makes no paid AI calls of its own.

## Connect Claude

The app's MCP server is at:

```
[[app-url]]/mcp
```

**Claude on the web and Claude Desktop**

Open Settings > Connectors, choose **Add custom connector**, name it PostSensei and paste the address above. Press **Connect**: your browser opens the app, where you sign in, pick your workspace and approve.

**Claude Code**

```sh
claude mcp add --transport http postsensei [[app-url]]/mcp
```

Then run `/mcp` in Claude Code, pick `postsensei` and authenticate. Your browser opens the app: sign in, pick your workspace and approve.

Other apps that support MCP connect to the same address and sign in the same way.

## What Claude can do

- **Write in your voice.** Ask "write a LinkedIn post about hiring our first engineer". Claude reads your Brand Brain for the topic and the LinkedIn playbook, drafts, revises with you and saves the draft.
- **Repurpose.** "Turn my last LinkedIn post into a Threads post and an X thread." Each version is rewritten for its network, not copied.
- **Make carousels.** "Make this a carousel for LinkedIn." Claude writes the slides and renders them with your carousel template.
- **Learn about you.** Tell Claude a story or a fact and it can save it to your Brand Brain, unconfirmed until you confirm it in the app.
- **Answer comments.** In the Inbox, Claude drafts replies in your voice.
- **Plan and schedule.** Claude can read your queue, find free slots and schedule posts when you ask.

Two prompts are ready to use: **write-post** and **repurpose-post**.

## What stays private

Claude only ever sees what the Brand Brain is allowed to share: private entries and unconfirmed facts are never included. Claude never publishes or schedules unless you ask it to, and your workspace's approval rules still apply.
