/**
 * Creates the Tabler plugins for the markup under `root`, the way the bundle
 * does for the whole page on load. Call it after adding HTML to the page, for
 * example after an HTMX swap or a fetched fragment. Elements that already have
 * an instance are left alone.
 */
export declare const init: (root?: ParentNode) => void;
/**
 * Disposes every registered plugin instance, Tabler's and Bootstrap's, on the
 * elements under `root`. Call it before removing or replacing markup, so the
 * instances release their listeners, observers and timers.
 */
export declare const dispose: (root?: ParentNode) => void;
