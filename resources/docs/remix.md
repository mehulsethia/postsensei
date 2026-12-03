# Remix

Seen a post you liked? Remix turns it into your own post, in your voice, instead of starting from a blank page. The post is your inspiration: Remix never copies it word for word, and a draft that repeats more than a few words in a row from it is rewritten before you see it.

Open it from **Create > Remix**. It writes with your [Brand Brain](brand-brain), so set that up first.

## 1. Bring in the post

| Way in | When to use it |
| --- | --- |
| **Link** | Paste the post's link. Remix reads X, Bluesky, Mastodon, YouTube and TikTok, your own Threads posts, and public LinkedIn, Facebook, Instagram and Pinterest posts and web pages when the network shows them to signed-out visitors. |
| **Paste text** | The network hides the post behind a login, or you only want part of it. |
| **Screenshot** | Add a screenshot and Remix reads the post's text, author and network from it. |

A link brings the post in its original form: its text, author and images, and its video when the network offers the file (X and Mastodon). YouTube and TikTok only share a cover image, and Bluesky streams its videos, so you get the cover. Tick any media to take it into your post. It belongs to its creator: use it only with permission, or credit them.

## 2. Choose how to use it

- **Same idea, my voice** rewrites the idea in your words, for your audience.
- **Add my own take** leads with your insight. Write what you think, or what the post misses, and the draft builds on it.
- **Pick an angle** lets the AI explain why the post works and suggest angles that fit your brand, each with an opening line and a framework. Pick one, edit it, or write your own.

## 3. Shape and write

Pick the network, length, goal and, if you like, a [framework](#frameworks). Remix writes a draft you can edit, then **Open in composer** takes it, with the media you ticked, to the composer, where you save, schedule or publish it as usual.

## Frameworks

A framework gives a post its structure. The draft follows its steps in order, without naming them. You can pick one in Remix, in **Brand Brain > Generate**, and in Claude (`list-content-frameworks-tool`, or the `framework` option of the `write-post` prompt).

| Framework | Steps | Best for |
| --- | --- | --- |
| **AIDA** | Attention, Interest, Desire, Action | Moving the reader to act on something. |
| **PAS** | Problem, Agitate, Solution | A pain your audience feels, and the way out. |
| **Before-After-Bridge** | Before, After, Bridge | Showing a transformation and how to get there. |
| **STAR** | Situation, Task, Action, Result | A story of something you did and how it turned out. |
| **FAB** | Features, Advantages, Benefits | Explaining a product, tool or offer. |
| **HERO** | Hook, Explanation, Result, Offer | Teaching something and ending with an offer. |
| **SCQA** | Situation, Complication, Question, Answer | Explaining a problem and its answer clearly. |
| **HEAR** | Hook, Example, Analysis, Recommendation | Breaking down an example and what to learn from it. |
| **PREP** | Point, Reason, Example, Point | Making one argument stick. |
| **CARS** | Context, Action, Result, Significance | Sharing a result and why it matters. |
| **QUEST** | Qualify, Understand, Educate, Stimulate, Transition | Speaking to one audience and moving them to a next step. |
| **SDS** | Situation, Diagnosis, Solution | Diagnosing a common mistake and fixing it. |

## With Claude

Ask Claude to remix a post: it reads the link with `read-source-post-tool`, takes your voice from `get-brand-context-tool`, and saves the draft for you to review.
