.bold { padding: 88px 88px 160px; display: flex; flex-direction: column; justify-content: center; }
.bold .heading strong, .bold .body strong { background: var(--accent); color: var(--on-accent); padding: 0 0.12em; border-radius: 0.12em; -webkit-box-decoration-break: clone; box-decoration-break: clone; }
.bold.cover { justify-content: flex-end; padding-bottom: 150px; }
.bold.cover::before { content: ''; position: absolute; top: 0; right: 0; width: 46%; height: 34%; background: var(--accent); border-bottom-left-radius: 48px; }
.bold.cover .heading { position: relative; }
.bold.cover .photo { margin-top: 0; margin-bottom: 48px; order: -1; }
.bold .kicker { position: absolute; top: 88px; left: 88px; font-size: 26px; font-weight: 700; letter-spacing: 0.08em; text-transform: uppercase; opacity: 0.7; }
.bold .number { width: 76px; height: 76px; border-radius: 50%; background: var(--accent); color: var(--on-accent); font-size: 34px; font-weight: 800; display: flex; align-items: center; justify-content: center; margin-bottom: 56px; }
.bold .heading + .body { margin-top: 44px; }
.bold .footer { position: absolute; left: 88px; right: 88px; bottom: 56px; display: flex; align-items: center; justify-content: space-between; }
.bold .swipe { font-size: 26px; font-weight: 700; display: flex; align-items: center; gap: 12px; }
.bold .swipe span { display: inline-flex; width: 52px; height: 52px; border-radius: 50%; background: var(--fg); color: var(--bg); align-items: center; justify-content: center; font-size: 28px; }
.bold .progress { position: absolute; left: 0; bottom: 0; height: 12px; background: var(--accent); }
