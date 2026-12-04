import {
    IconBrandAndroid,
    IconBrandApple,
    IconBrandChrome,
    IconBrandEdge,
    IconBrandFirefox,
    IconBrandOpera,
    IconBrandSafari,
    IconBrandUbuntu,
    IconBrandVivaldi,
    IconBrandWindows,
    IconBrandYandex,
    IconDeviceDesktop,
    IconTerminal2,
    IconWorld,
} from '@tabler/icons-vue';
import type { Component } from 'vue';

/**
 * Best-effort browser/OS detection from a user-agent string.
 *
 * Order matters: more specific identifiers (Edge, Opera, Samsung, etc.) must
 * be checked before the engines they piggyback on (Chrome, Safari).
 */

export const parseBrowserName = (userAgent: string | null): string => {
    if (!userAgent) {
        return 'Unknown browser';
    }

    if (
        userAgent.includes('Edg/') ||
        userAgent.includes('EdgiOS/') ||
        userAgent.includes('EdgA/')
    ) {
        return 'Edge';
    }

    if (userAgent.includes('OPR/') || userAgent.includes('Opera/')) {
        return 'Opera';
    }

    if (userAgent.includes('Vivaldi/')) {
        return 'Vivaldi';
    }

    if (userAgent.includes('SamsungBrowser/')) {
        return 'Samsung Internet';
    }

    if (userAgent.includes('UCBrowser/')) {
        return 'UC Browser';
    }

    if (userAgent.includes('YaBrowser/')) {
        return 'Yandex';
    }

    if (userAgent.includes('DuckDuckGo/') || userAgent.includes('Ddg/')) {
        return 'DuckDuckGo';
    }

    if (userAgent.includes('HuaweiBrowser/')) {
        return 'Huawei Browser';
    }

    if (userAgent.includes('VivoBrowser/')) {
        return 'Vivo Browser';
    }

    if (userAgent.includes('QQBrowser/')) {
        return 'QQ Browser';
    }

    if (userAgent.includes('Ecosia')) {
        return 'Ecosia';
    }

    if (userAgent.startsWith('curl/')) {
        return 'curl';
    }

    if (userAgent.includes('FxiOS/') || userAgent.includes('Firefox/')) {
        return 'Firefox';
    }

    if (userAgent.includes('Chromium/')) {
        return 'Chromium';
    }

    if (userAgent.includes('CriOS/') || userAgent.includes('Chrome/')) {
        return 'Chrome';
    }

    if (userAgent.includes('Safari/')) {
        return 'Safari';
    }

    if (userAgent.includes('Trident/') || userAgent.includes('MSIE ')) {
        return 'Internet Explorer';
    }

    return 'Unknown browser';
};

export const parseOsName = (userAgent: string | null): string | null => {
    if (!userAgent) {
        return null;
    }

    if (/PlayStation/.test(userAgent)) {
        return 'PlayStation';
    }

    if (/KAIOS/i.test(userAgent)) {
        return 'KaiOS';
    }

    if (/Tizen/.test(userAgent)) {
        return 'Tizen';
    }

    if (/HarmonyOS|OpenHarmony/.test(userAgent)) {
        return 'HarmonyOS';
    }

    if (/Silk\/|Kindle|KF[A-Z]{2,4}\b/.test(userAgent)) {
        return 'Fire OS';
    }

    if (/iPad/.test(userAgent)) {
        return 'iPadOS';
    }

    if (/iPhone|iPod/.test(userAgent)) {
        return 'iOS';
    }

    if (/Android/.test(userAgent)) {
        return 'Android';
    }

    if (/Windows Phone/.test(userAgent)) {
        return 'Windows Phone';
    }

    if (/Windows NT/.test(userAgent)) {
        return 'Windows';
    }

    if (/Mac OS X|Macintosh/.test(userAgent)) {
        return 'macOS';
    }

    if (/CrOS/.test(userAgent)) {
        return 'ChromeOS';
    }

    if (/FreeBSD|OpenBSD|NetBSD/.test(userAgent)) {
        return 'BSD';
    }

    if (/Ubuntu/.test(userAgent)) {
        return 'Ubuntu';
    }

    if (/Fedora/.test(userAgent)) {
        return 'Fedora';
    }

    if (/Linux/.test(userAgent)) {
        return 'Linux';
    }

    return null;
};

/** Browsers drawn with their Tabler brand icon; any other browser gets a globe. */
const BROWSER_ICONS: Record<string, Component> = {
    Chrome: IconBrandChrome,
    Chromium: IconBrandChrome,
    curl: IconTerminal2,
    Edge: IconBrandEdge,
    Firefox: IconBrandFirefox,
    Opera: IconBrandOpera,
    Safari: IconBrandSafari,
    Vivaldi: IconBrandVivaldi,
    Yandex: IconBrandYandex,
};

/** Systems drawn with their Tabler brand icon; any other system gets a monitor. */
const OS_ICONS: Record<string, Component> = {
    Android: IconBrandAndroid,
    ChromeOS: IconBrandChrome,
    iOS: IconBrandApple,
    iPadOS: IconBrandApple,
    macOS: IconBrandApple,
    Ubuntu: IconBrandUbuntu,
    Windows: IconBrandWindows,
    'Windows Phone': IconBrandWindows,
};

export const browserIcon = (userAgent: string | null): Component => {
    const icon = BROWSER_ICONS[parseBrowserName(userAgent)];

    if (icon === undefined) {
        return IconWorld;
    }

    return icon;
};

export const osIcon = (userAgent: string | null): Component => {
    const os = parseOsName(userAgent);

    if (os === null) {
        return IconDeviceDesktop;
    }

    const icon = OS_ICONS[os];

    if (icon === undefined) {
        return IconDeviceDesktop;
    }

    return icon;
};
