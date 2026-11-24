<?php

declare(strict_types=1);

test('the shared tokens match the design system', function () {
    $styles = file_get_contents(resource_path('css/app.css'));
    $buttons = file_get_contents(resource_path('js/components/ui/button/index.ts'));

    // Personal Brand OS tokens (DECISIONS.md 015): cream canvas, ink text, lime primary,
    // olive accent text, Helvetica Neue from the system, 12px radius.
    expect($styles)
        ->toContain('--primary: #d4f53c;')
        ->toContain('--primary-foreground: #161616;')
        ->toContain('--primary-hover: #c6e92a;')
        ->toContain('--primary-strong: #161616;')
        ->toContain('--primary-subtle: #eff8cb;')
        ->toContain('--primary-text: #5b6e00;')
        ->toContain('--ring: #809a08;')
        ->toContain('--sidebar-primary: #d4f53c;')
        ->toContain('--success-subtle: #d9f1d1;')
        ->toContain('--success-text: #337046;')
        ->toContain('--color-primary-strong: var(--primary-strong);')
        ->toContain('--foreground: #161616;')
        ->toContain('--border: #e4e2d9;')
        ->toContain('--border-strong: #d6d4ca;')
        ->toContain('--sidebar: #f3f2ef;')
        ->toContain('--success: #4e975b;')
        ->toContain('--color-success: var(--success);')
        ->toContain('--destructive-text: #7f0f00;')
        ->toContain('--color-destructive-text: var(--destructive-text);')
        ->toContain('--critical: #ffb2a8;')
        ->toContain('--critical-hover: #ff8575;')
        ->toContain('--color-critical: var(--critical);')
        ->toContain("--font-sans: 'Helvetica Neue', Helvetica, Arial, ui-sans-serif")
        ->toContain("--font-heading: 'Helvetica Neue', Helvetica, Arial, ui-sans-serif")
        ->toContain('--font-heading: var(--font-heading);')
        ->toContain('--radius: 0.75rem;')
        ->toContain('--text-sm: 14px;')
        ->toContain('--rating: #b45309;')
        ->toContain('--rating: #facc15;')
        ->toContain('--color-rating: var(--rating);');

    expect($styles)->not->toContain('#fa5d19')->not->toContain('#6d28d9');

    // No web font is loaded (decision 015).
    expect(file_get_contents(resource_path('views/app.blade.php')))
        ->not->toContain('fonts.googleapis.com')
        ->not->toContain('family=Inter');

    expect(file_get_contents(resource_path('js/components/ui/badge/index.ts')))
        ->toContain('bg-success-subtle text-success-text');

    expect(file_get_contents(resource_path('js/components/ui/switch/Switch.vue')))
        ->toContain('data-[state=checked]:bg-primary-strong')
        ->not->toContain('bg-success');

    expect(file_get_contents(resource_path('js/components/command-palette/CommandPaletteItem.vue')))
        ->toContain('bg-primary-subtle')
        ->not->toContain('success');

    expect($buttons)
        ->toContain('rounded-full')
        ->toContain('bg-primary text-primary-foreground hover:bg-primary-hover')
        ->toContain('bg-critical text-foreground hover:bg-critical-hover')
        ->toContain('"default": "h-8 px-4"')
        ->toContain('"lg": "h-10 gap-2 px-5"');
});

test('post pages use the full-width design while retaining the composer', function () {
    $posts = file_get_contents(resource_path('js/pages/publish/Index.vue'));
    $tabs = file_get_contents(resource_path('js/components/publish/PublishTabs.vue'));
    $layout = file_get_contents(resource_path('js/layouts/app/AppSidebarLayout.vue'));

    expect($posts)
        ->toContain('<AppLayout full-width>')
        ->toContain('data-testid="posts-scroll"')
        ->toContain('<PublishTabs')
        ->toContain('<PostComposerDialog');

    expect($tabs)->toContain('data-testid="posts-tabs"');

    expect($layout)
        ->toContain('<SidebarProvider v-model:open="sidebarOpen"')
        ->toContain('<GlobalPostComposer />');
});
