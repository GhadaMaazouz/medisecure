/**
 * Runs the callback after a form was reset, when `belongs` accepts that form.
 * `reset` fires before the browser restores the fields, so the callback waits
 * a tick, and a reset that was prevented is skipped. The listener sits on the
 * document, so a field that moves to another form is still covered.
 * Returns a function that stops the listening.
 */
export declare const onFormReset: (belongs: (form: HTMLFormElement) => boolean, callback: () => void) => (() => void);
