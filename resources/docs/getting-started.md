# Getting started

## Run the app

PostSensei runs on your Mac with Laravel Herd. From the project folder:

```sh
./dev start
```

This starts the background workers (publishing, analytics), the scheduler, live updates and the Brand Brain service. `./dev status` tells you whether each one is running. Leave it running while you use the app: without the workers, scheduled posts wait.

Open [postsensei.test](http://postsensei.test) and sign in.

## Connect a channel

1. In the sidebar, click **+** next to your channels and pick a network.
2. You are sent to the network to sign in and allow access. Keep every permission checked: a missing one stops publishing or insights for that channel, and the app will ask you to reconnect.
3. Back in the app, pick the accounts or pages to add and press **Finish connection**.

Each network has its own requirements, such as a professional Instagram account or a Bluesky app password. See the guide for your network under **Networks** in this documentation.

## Set your posting times

Open a channel and go to **Posting schedule**. Pick the days and times you want posts to go out, or let the app suggest times. Posts you add to the queue take the next free time.

## Write your first post

Press **New** in the sidebar, write your post, pick the channels and choose **Add to queue**, a custom time, or **Publish now**. Save it as a draft if you are not ready.

To write with Claude in your own voice, fill in your [Brand Brain](brand-brain) first, then [connect Claude](ai/introduction).
