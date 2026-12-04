<!--
DRAFT. Before publishing: fill in every [bracketed] detail, confirm the hosting and storage
regions and the AI providers your workspace uses, and have a lawyer review it for the countries
you sell in. The Chrome Web Store needs this page at a public URL (set it in
extensions/chrome/src/links.ts and in the store listing).
-->

# Chrome extension privacy policy

Last updated: 3 December 2026

The PostSensei Chrome extension (the "extension") saves posts you choose from LinkedIn, X, Instagram and Threads to Saved in your PostSensei workspace. It is provided by [Company legal name], [registered address] ("we", "us"). Questions about this policy: [privacy@your-domain].

This policy covers the extension. Your PostSensei account and workspace are covered by the [PostSensei privacy policy](/legal/privacy).

## In short

- The extension reads a post only when you click: the toolbar button, a Save button or Import all.
- What it reads goes to the PostSensei address you entered, and nowhere else.
- It has no analytics, no ads and no tracking, and it never reads your messages, passwords or browsing history.
- The posts you save are other people's content, and often their personal data. You decide what to save, so you are responsible for it (see "Other people's personal data" below).

## What the extension collects

**From a post you save** (only when you click):

| Data                                                 | Example                                                  |
| ---------------------------------------------------- | -------------------------------------------------------- |
| The post's link                                      | `https://www.linkedin.com/feed/update/urn:li:activity:…` |
| The author's name and public handle                  | Jane Doe, `@janedoe`                                     |
| The post's text, and its time when the page shows it | The words of the post                                    |
| Its images: their links and descriptions             | The image and its alt text                               |
| A video's cover image link                           | Not the video itself                                     |
| Where the save came from                             | "Chrome extension"                                       |

The extension reads only the posts on the page you are on, and only the parts listed above. It does not read comments, likes, follower lists, profiles, messages or anything else on the page.

**Kept in your browser only** (Chrome's extension storage, on this device):

- your PostSensei address and API key
- whether you turned on Save buttons and Import all
- how many posts you saved per network today, for the daily limit of 100

The API key is only ever sent to your PostSensei address. None of these settings is sent anywhere else.

**Never collected:** your social network passwords or cookies, your browsing history, pages you did not save from, your private messages, your location, or any usage analytics.

## Where it goes and where it is stored

The extension sends the posts you save to the PostSensei address you entered in its settings, over HTTPS, with your API key.

- **PostSensei hosted by us:** saved posts are stored in our database, hosted by [hosting provider] in [region]. A small preview copy of each saved post's first image is stored by [storage provider, for example Cloudflare R2] in [region]. We copy it because networks' image links expire.
- **PostSensei run by you or your organisation:** the posts go to that server, and whoever runs it controls them. We receive nothing.

## How saved posts are used

Saved posts are used only to give you the features you use in PostSensei:

- showing them in Saved, searching them, and keeping them as ideas;
- Remix, which drafts a post of your own from a saved post. To do this, the post's text and your Brand Brain are sent to the AI provider configured for your workspace ([list providers, for example Anthropic]), under that provider's terms, which do not let it train on the data;
- Claude, if you connect it to PostSensei: Claude can read your saved posts when you ask it to.

**View original** in Saved shows a saved post through its network's official embed (X, LinkedIn, Instagram, Threads or YouTube). It loads only when you click it, straight from that network, which then receives your IP address and may set its own cookies under its privacy policy. Nothing from the embed is stored by PostSensei.

We do not sell saved posts, use them for advertising, share them with data brokers, or use them to train AI models. People in your workspace can see what is saved there.

The use of information received from the extension adheres to the [Chrome Web Store User Data Policy](https://developer.chrome.com/docs/webstore/program-policies/user-data-faq), including its Limited Use requirements.

## Other people's personal data

A saved post holds someone else's name, handle and words, and sometimes their photo. Under the EU and UK GDPR and India's Digital Personal Data Protection Act 2023 (DPDP Act), that is personal data.

- **You decide what to save and why,** so for the posts you save you (or your organisation) are the controller under the GDPR and the Data Fiduciary under the DPDP Act.
- **When we host your PostSensei, we process saved posts on your behalf** and only on your instructions: we are your processor (GDPR) and Data Processor (DPDP Act).
- You need a lawful reason to keep each post, such as a legitimate interest in studying content for your own writing. Save only what you need, and delete a post when its author asks you to.

If you published a post and want it removed from a PostSensei we host, write to [privacy@your-domain] with the post's link. We will tell the workspace that saved it, and remove it ourselves where the law requires.

## How long it is kept

- A saved post and its image copies stay until you **Dismiss** it in Saved, or until the workspace is deleted. Both delete the image copies too.
- Backups of the hosted service are kept for [30] days, then deleted.
- Settings in your browser stay until you remove the extension or clear its data.

## Your choices and rights

- **Delete one post:** Dismiss it in Saved.
- **Delete everything:** delete the workspace in PostSensei.
- **Stop sending:** remove the extension, or delete its API key in PostSensei under **Settings > API keys**.
- **Save less:** Save buttons and Import all are off until you turn them on, and you can turn them off at any time in the extension's settings.

Depending on where you live, you can ask us to access, correct, delete or export your personal data, object to or restrict its use, or withdraw consent. Under the DPDP Act you can also nominate someone to exercise your rights and seek grievance redressal. Write to [privacy@your-domain]; we answer within [30] days.

Grievance officer (DPDP Act): [name], [email], [address].

You can also complain to your data protection authority: in the EU, the authority of your country; in the UK, the ICO; in India, the Data Protection Board of India.

## Permissions the extension asks for

| Permission                                       | Why                                                                                 |
| ------------------------------------------------ | ----------------------------------------------------------------------------------- |
| Storage                                          | To keep your settings and the daily count in your browser.                          |
| LinkedIn, X, Instagram and Threads sites         | To read the posts you choose to save, and to show Save buttons if you turn them on. |
| Your PostSensei address (asked when you connect) | To send the posts you save to your workspace.                                       |

## Security

Everything is sent over HTTPS with your API key. Each workspace's saved posts are kept apart from every other workspace's. Saved text is always shown as plain text, never run as code.

## Children

The extension is not meant for anyone under 18.

## Changes

We will update this page when the extension's handling of data changes, and change the date at the top. For a significant change, we will tell you in the extension or in PostSensei before it takes effect.

## Contact

[Company legal name], [registered address], [privacy@your-domain].
