import {
    useIntersectionObserver,
    usePreferredReducedMotion,
} from '@vueuse/core';
import { onBeforeUnmount, type Ref } from 'vue';

/** Resolves after `milliseconds`, for stepping a demo scene. */
export const wait = (milliseconds: number): Promise<void> =>
    new Promise((resolve) => {
        window.setTimeout(resolve, milliseconds);
    });

/**
 * Plays a landing page demo in a loop while it is on screen, and stops when it scrolls away.
 * A visitor who prefers reduced motion sees its final frame instead. `scene` runs one pass and
 * must return as soon as `isCurrent()` turns false.
 */
export const useDemoPlayback = (
    target: Ref<HTMLElement | null>,
    scene: (isCurrent: () => boolean) => Promise<void>,
    showFinal: () => void,
): void => {
    const motion = usePreferredReducedMotion();
    let run = 0;
    let playing = false;

    const stop = (): void => {
        run += 1;
        playing = false;
    };

    const start = async (): Promise<void> => {
        if (playing) {
            return;
        }

        run += 1;
        playing = true;
        const id = run;
        const isCurrent = (): boolean => id === run;

        while (isCurrent()) {
            await scene(isCurrent);
        }
    };

    useIntersectionObserver(
        target,
        ([entry]) => {
            if (motion.value === 'reduce') {
                stop();
                showFinal();

                return;
            }

            if (entry?.isIntersecting) {
                void start();

                return;
            }

            stop();
        },
        { threshold: 0.2 },
    );

    onBeforeUnmount(stop);
};
