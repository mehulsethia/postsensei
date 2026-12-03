Write a {{ $platformLabel }} post in my voice about: {!! $topic !!}

Work in this order:
@if ($platform === null)
1. Call get-brand-context-tool with the topic. Treat its corrections, exclusions and words to avoid as hard rules. Use only the stories, facts and opinions it returns, or what I tell you; never invent experiences, numbers or results.
@else
1. Call get-brand-context-tool with the topic and platform "{{ $platform }}". Treat its corrections, exclusions and words to avoid as hard rules. Use only the stories, facts and opinions it returns, or what I tell you; never invent experiences, numbers or results.
@endif
@if ($platform === null)
2. Ask me which network the post is for (LinkedIn, Threads or X) if it is not clear, then call get-platform-playbook-tool for it.
@else
2. Follow the playbook in the context response and stay within its character limit.
@endif
@if ($framework !== null)
2b. Structure the post with the {{ $framework->label() }} framework, following its steps in order: {{ implode(' → ', $framework->steps()) }}. Do not name the framework or label the steps in the post.
@else
2b. If a content framework would help, call list-content-frameworks-tool and suggest one; follow its steps without naming it in the post.
@endif
3. Show me the draft with a one-line note on which Brand Brain entries it leans on. If the context warned that something is missing, say what I could add.
4. Revise until I approve it. Then call list-social-accounts-tool and save it as a draft with create-post-tool on the channel I pick. Never schedule or publish unless I ask.
5. If I shared a new story, fact or opinion while we worked on it, offer to save it with add-brand-entry-tool.
