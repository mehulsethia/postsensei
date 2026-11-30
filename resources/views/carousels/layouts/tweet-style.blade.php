.tweet { padding: 96px 104px; display: flex; flex-direction: column; justify-content: center; }
.tweet-post { display: flex; flex-direction: column; }
.tweet-author { display: flex; align-items: center; gap: 28px; margin-bottom: 48px; }
.tweet .avatar { width: 128px; height: 128px; font-size: 44px; }
.tweet-names { min-width: 0; }
.tweet-names .name { font-size: 52px; font-weight: 700; line-height: 1.15; letter-spacing: -0.01em; display: flex; align-items: center; gap: 12px; }
.tweet-names .handle { font-size: 44px; line-height: 1.2; opacity: 0.5; margin-top: 4px; }
.tweet .verified { margin-left: 0; width: 0.85em; height: 0.85em; }
.tweet-text { line-height: 1.32; letter-spacing: -0.005em; text-wrap: pretty; white-space: normal; }
.tweet-text > * + * { margin-top: 0.75em; }
.tweet-text ul, .tweet-text ol { padding-left: 1.1em; }
.tweet-text li + li { margin-top: 0.35em; }
.tweet-text strong { font-weight: 700; }
.tweet .bottom { position: absolute; left: 104px; right: 104px; bottom: 72px; display: flex; justify-content: space-between; font-size: 26px; opacity: 0.45; }
