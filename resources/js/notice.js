import {reactive} from 'vue';

export const NOTICE_MILLISECONDS = 6000;

/**
 * Create a notice store: one short message that clears itself after a few seconds.
 * A new message replaces the current one and starts the time again.
 * @param {Object} options
 * @param {Number} options.milliseconds How long a message stays
 */
export function createNotice({milliseconds = NOTICE_MILLISECONDS} = {}) {
    const state = reactive({message: ''});
    let timer = null;

    function clear() {
        clearTimeout(timer);
        timer = null;
        state.message = '';
    }

    return {
        state,
        show(message) {
            clearTimeout(timer);
            state.message = message;
            timer = setTimeout(clear, milliseconds);
        },
        clear,
    };
}

export const notice = createNotice();
