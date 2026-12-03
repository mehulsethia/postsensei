import { readAll, readerFor } from '@/readers/index';

/** Test entry: exposes the readers to a page so Playwright can run them against fixtures. */
(globalThis as unknown as { PostSenseiReaders: unknown }).PostSenseiReaders = {
    readAll,
    readerFor,
};
