@if(config('services.crisp.website_id'))
{{-- Crisp support chat. The bubble shows on public pages only; inside the app
     it stays hidden until "Chat support" in the user menu opens it
     (resources/js/lib/supportChat.ts keeps that in step across visits). --}}
<script>
    window.$crisp = [];
    window.CRISP_WEBSITE_ID = @json(config('services.crisp.website_id'));
    @auth
    window.$crisp.push(['do', 'chat:hide']);
    @endauth
    (function () {
        var d = document;
        var s = d.createElement('script');
        s.src = 'https://client.crisp.chat/l.js';
        s.async = 1;
        d.getElementsByTagName('head')[0].appendChild(s);
    })();
</script>
@endif
