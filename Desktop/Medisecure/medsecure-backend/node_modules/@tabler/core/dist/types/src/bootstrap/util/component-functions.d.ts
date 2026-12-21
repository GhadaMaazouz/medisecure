/**
 * --------------------------------------------------------------------------
 * Bootstrap util/component-functions.ts
 * Licensed under MIT (https://github.com/twbs/bootstrap/blob/main/LICENSE)
 * --------------------------------------------------------------------------
 */
type ComponentInstance = unknown;
interface PluginComponent {
    NAME: string;
    getOrCreateInstance(element: HTMLElement | string | null, config?: object): ComponentInstance;
}
interface RegisteredPlugin extends PluginComponent {
    getInstance(element: HTMLElement): {
        dispose(): void;
    } | null;
}
interface EventActionData {
    targets: HTMLElement[];
    event: Event;
}
interface PluginEventActionData extends EventActionData {
    instances: ComponentInstance[];
}
interface DismissibleComponent {
    EVENT_KEY: string;
    NAME: string;
    getOrCreateInstance(element: HTMLElement | string | null): ComponentInstance;
}
declare const enableDismissTrigger: (component: DismissibleComponent, method?: string, closestSelector?: string) => void;
declare const eventAction: (onEvent: string, stringSelector: string, callback: (data: EventActionData) => void) => void;
declare const eventActionOnPlugin: (Plugin: PluginComponent, onEvent: string, stringSelector: string, method: string, callback?: ((data: PluginEventActionData) => void) | null) => void;
type ElementFilter = (element: HTMLElement) => boolean;
type ElementConfig = (element: HTMLElement) => object;
type StartTime = 'import' | 'ready' | 'load';
interface RegistrationOptions {
    selector?: string | null;
    filter?: ElementFilter | null;
    config?: ElementConfig | null;
    when?: StartTime;
    onCreate?: ((instance: ComponentInstance, element: HTMLElement) => void) | null;
    onInit?: ((root: ParentNode) => void) | null;
}
interface Registration {
    Plugin: RegisteredPlugin;
    selector: string | null;
    filter: ElementFilter | null;
    config: ElementConfig | null;
    onCreate?: RegistrationOptions['onCreate'];
    onInit?: RegistrationOptions['onInit'];
}
declare const withDescendants: (root: ParentNode, selector?: string) => HTMLElement[];
/**
 * Starts one registration for the markup under `root`: creates the plugin on
 * every matching element and runs `onInit`. One element with a broken config
 * must not stop the rest, so the error is logged and the loop goes on.
 */
declare const initRegistration: ({ selector, Plugin, filter, config, onCreate, onInit }: Registration, root: ParentNode) => void;
/**
 * Remembers the plugin, so `init()` and `dispose()` cover it, and starts it
 * for the whole page at the `when` moment. Without a `selector` the plugin
 * only starts from its triggers, and the registration lets `dispose()` find it.
 */
declare const registerPlugin: (Plugin: RegisteredPlugin, options?: RegistrationOptions) => void;
declare const getRegistry: () => readonly Registration[];
export { enableDismissTrigger, eventAction, eventActionOnPlugin, getRegistry, initRegistration, registerPlugin, withDescendants };
export type { PluginComponent, RegisteredPlugin, Registration, RegistrationOptions };
