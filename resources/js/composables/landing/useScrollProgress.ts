import {
    useElementBounding,
    usePreferredReducedMotion,
    useWindowSize,
} from '@vueuse/core';
import { computed, type ComputedRef, type Ref } from 'vue';

import { clamp } from '@/lib/helpers';

/**
 * How far an element has travelled through the viewport, from 0 (its top just entered at the
 * bottom of the screen) to 1 (its top reached `endAt` of the screen height). The landing page's
 * scroll effects (the hero frame flattening, the story's parallax) read it. A visitor who
 * prefers reduced motion always gets 1, the final state.
 */
export const useScrollProgress = (
    target: Ref<HTMLElement | null>,
    endAt = 0.25,
): ComputedRef<number> => {
    const { top } = useElementBounding(target, { windowScroll: true });
    const { height } = useWindowSize();
    const motion = usePreferredReducedMotion();

    return computed((): number => {
        if (motion.value === 'reduce') {
            return 1;
        }

        const start = height.value;
        const end = height.value * endAt;
        const travelled = (start - top.value) / (start - end);

        return clamp(travelled, 0, 1);
    });
};
